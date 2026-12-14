@extends('admin.layouts.app')

@section('title', 'User Management & Roles - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-indigo-500 pms-ring-4 pms-ring-indigo-50 pms-animate-pulse"></span>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight">System &amp; Employee Access Management</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium">Create and manage hotel staff accounts and assign specific module permissions.</p>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 pms-active-bg-indigo-800 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="openAddUserModal()">
        <i class="fa-solid fa-user-plus"></i> Add New Employee / User
      </button>
    </div>
  </div>

  <!-- Metric Overview Cards -->
  <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-lg-grid-cols-6 pms-gap-3 pms-sm-gap-4">
    <!-- Total Users -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm">
      <div class="d-flex align-items-center justify-content-between pms-text-slate-400 pms-mb-1-5">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider">Total Users</span>
        <i class="fa-solid fa-users pms-text-indigo-500 pms-text-sm"></i>
      </div>
      <div class="pms-text-xl fw-bolder pms-text-slate-800">{{ $totalUsers }}</div>
      <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5">Registered accounts</div>
    </div>

    <!-- Active Staff -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm">
      <div class="d-flex align-items-center justify-content-between pms-text-slate-400 pms-mb-1-5">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider">Active Staff</span>
        <i class="fa-solid fa-user-check pms-text-emerald-500 pms-text-sm"></i>
      </div>
      <div class="pms-text-xl fw-bolder pms-text-emerald-600">{{ $activeUsers }}</div>
      <div class="pms-text-10px pms-text-emerald-500 fw-medium pms-mt-0-5">Able to login</div>
    </div>

    <!-- Front Office -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm">
      <div class="d-flex align-items-center justify-content-between pms-text-slate-400 pms-mb-1-5">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider">Front Office</span>
        <i class="fa-solid fa-desktop pms-text-indigo-500 pms-text-sm"></i>
      </div>
      <div class="pms-text-xl fw-bolder pms-text-indigo-700">{{ $frontOfficeCount }}</div>
      <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5">Desk &amp; Folio access</div>
    </div>

    <!-- POS Sales -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm">
      <div class="d-flex align-items-center justify-content-between pms-text-slate-400 pms-mb-1-5">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider">POS Sales</span>
        <i class="fa-solid fa-utensils pms-text-emerald-500 pms-text-sm"></i>
      </div>
      <div class="pms-text-xl fw-bolder pms-text-emerald-700">{{ $posCount }}</div>
      <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5">Restaurant dining</div>
    </div>

    <!-- Stores Stock -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm">
      <div class="d-flex align-items-center justify-content-between pms-text-slate-400 pms-mb-1-5">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider">Stores</span>
        <i class="fa-solid fa-boxes-stacked pms-text-amber-500 pms-text-sm"></i>
      </div>
      <div class="pms-text-xl fw-bolder pms-text-amber-700">{{ $storesCount }}</div>
      <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5">Inventory &amp; Menus</div>
    </div>

    <!-- Banquet -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm">
      <div class="d-flex align-items-center justify-content-between pms-text-slate-400 pms-mb-1-5">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider">Banquet</span>
        <i class="fa-solid fa-champagne-glasses pms-text-purple-500 pms-text-sm"></i>
      </div>
      <div class="pms-text-xl fw-bolder pms-text-purple-700">{{ $banquetCount }}</div>
      <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5">Halls &amp; Event orders</div>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0 pms-space-y-4">
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        
        <!-- Table Header & Controls -->
        <div class="pms-p-5 border-bottom pms-border-slate-200-80 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-sm fw-bold pms-text-slate-900 pms-tracking-tight">Staff &amp; User Accounts Register</h2>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80" id="users-count">{{ $users->total() }} Employees</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">
              Configure credentials, phone login, and assigned modules (Front Office, POS, Stores, Banquet).
            </p>
          </div>
          <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer flex-shrink-0" onclick="openAddUserModal()">
            <i class="fa-solid fa-plus"></i> Add User
          </button>
        </div>

        <!-- Filter Ribbon Toolbar -->
        <form method="GET" action="{{ route('admin.users.index') }}" class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3" id="users-filter-form">
          <div class="d-flex align-items-center pms-gap-2-5 pms-flex-1 pms-min-w-280px">
            <div class="position-relative pms-flex-1 pms-max-w-sm">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" name="search" class="pms-h-9-5 pms-pl-8 pms-pr-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="Search by name or email..." value="{{ request('search') }}">
            </div>

            <!-- Role Filter -->
            <select name="role" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="document.getElementById('users-filter-form').submit()">
              <option value="">All Roles</option>
              <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
              <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff / Employee</option>
            </select>

            <!-- Section Filter -->
            <select name="section" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="document.getElementById('users-filter-form').submit()">
              <option value="">All Sections</option>
              <option value="frontoffice" {{ request('section') === 'frontoffice' ? 'selected' : '' }}>Front Office</option>
              <option value="pos" {{ request('section') === 'pos' ? 'selected' : '' }}>POS Sales</option>
              <option value="stores" {{ request('section') === 'stores' ? 'selected' : '' }}>Stores</option>
              <option value="banquet" {{ request('section') === 'banquet' ? 'selected' : '' }}>Banquet</option>
              <option value="accounts" {{ request('section') === 'accounts' ? 'selected' : '' }}>Accounts</option>
              <option value="logs" {{ request('section') === 'logs' ? 'selected' : '' }}>Staff Logs</option>
            </select>

            <!-- Status Filter -->
            <select name="status" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="document.getElementById('users-filter-form').submit()">
              <option value="">All Statuses</option>
              <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
          </div>

          <div class="d-flex align-items-center gap-2">
            <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
              <i class="fa-solid fa-filter"></i> Apply
            </button>
            <a href="{{ route('admin.users.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3 pms-text-xs fw-bold pms-text-slate-600 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 rounded-3 pms-transition-all shadow-sm">
              <i class="fa-solid fa-rotate-left"></i> Reset
            </a>
          </div>
        </form>

        <!-- Users Table -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse pms-text-xs" id="users-table">
            <thead>
              <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
                <th class="pms-py-3 px-3 pms-w-12 text-center">#</th>
                <th class="pms-py-3 px-3 pms-min-w-200px">Employee / User</th>
                <th class="pms-py-3 px-3 pms-min-w-180px">Email Address (Login ID)</th>
                <th class="pms-py-3 px-3 pms-min-w-120px">Role</th>
                <th class="pms-py-3 px-3 pms-min-w-280px">Assigned Sections (Allowed Views)</th>
                <th class="pms-py-3 px-3 pms-w-28 text-center">Status</th>
                <th class="pms-py-3 px-3 pms-w-32 text-end">Actions</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100">
              @forelse($users as $index => $u)
                @php
                  $isCurrent = Auth::id() === $u->id;
                  $isAdmin = $u->isAdmin();
                  $sections = $u->assigned_sections ?? [];
                  if ($isAdmin) {
                    $sections = ['frontoffice', 'pos', 'stores', 'banquet', 'accounts', 'admin'];
                  }
                @endphp
                <tr class="pms-hover-bg-indigo-50-20 pms-transition-colors {{ $isCurrent ? 'pms-bg-indigo-50-30' : '' }}" id="user-row-{{ $u->id }}">
                  <td class="pms-py-3 px-3 text-center fw-bold pms-text-slate-400">
                    {{ $users->firstItem() + $index }}
                  </td>
                  <td class="pms-py-3 px-3">
                    <div class="d-flex align-items-center pms-gap-3">
                      <div class="pms-w-8 pms-h-8 rounded-3 pms-bg-linear-to-br {{ $isAdmin ? 'pms-from-indigo-600 pms-to-violet-600' : 'pms-from-slate-700 pms-to-slate-900' }} text-white fw-bolder pms-text-xs d-flex align-items-center justify-content-center shadow-sm">
                        {{ strtoupper(substr($u->name, 0, 2)) }}
                      </div>
                      <div>
                        <div class="fw-bold pms-text-slate-900 d-flex align-items-center pms-gap-1-5">
                          {{ $u->name }}
                          @if($isCurrent)
                            <span class="pms-text-9px fw-bolder text-uppercase pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200">You</span>
                          @endif
                        </div>
                        <div class="pms-text-11px pms-text-slate-400 fw-medium pms-mt-0-5">
                          Staff ID: #{{ $u->id }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="pms-py-3 px-3 font-monospace fw-bold pms-text-slate-800">
                    <div class="d-inline-flex align-items-center pms-gap-1-5">
                      <i class="fa-solid fa-envelope pms-text-indigo-500 pms-text-xs"></i>
                      <span>{{ $u->email }}</span>
                    </div>
                  </td>
                  <td class="pms-py-3 px-3">
                    @if($isAdmin)
                      <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-pill pms-text-10-5px fw-bolder pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                        <i class="fa-solid fa-shield-halved pms-text-10px"></i> Administrator
                      </span>
                    @else
                      <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-pill pms-text-10-5px fw-bold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">
                        <i class="fa-solid fa-user pms-text-10px pms-text-slate-400"></i> Staff / Employee
                      </span>
                    @endif
                  </td>
                  <td class="pms-py-3 px-3">
                    @if($isAdmin)
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-linear-to-r pms-from-indigo-50 pms-to-purple-50 pms-text-indigo-800 border pms-border-indigo-200">
                        <i class="fa-solid fa-unlock-keyhole pms-text-indigo-600"></i> Full Access (All Sections &amp; Settings)
                      </span>
                    @else
                      <div class="d-flex flex-wrap gap-1">
                        @if(empty($sections))
                          <span class="pms-text-slate-400 pms-text-xs fst-italic">No sections assigned</span>
                        @else
                          @foreach($sections as $sec)
                            @php
                              $secKey = strtolower($sec);
                              $badgeClass = match($secKey) {
                                'frontoffice' => 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200',
                                'pos'         => 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200',
                                'stores'      => 'pms-bg-amber-50 pms-text-amber-800 pms-border-amber-200',
                                'banquet'     => 'pms-bg-purple-50 pms-text-purple-700 pms-border-purple-200',
                                'accounts'    => 'pms-bg-violet-50 pms-text-violet-700 pms-border-violet-200',
                                'logs'        => 'pms-bg-sky-50 pms-text-sky-700 pms-border-sky-200',
                                default       => 'pms-bg-slate-100 pms-text-slate-700 pms-border-slate-200',
                              };
                              $secLabel = match($secKey) {
                                'frontoffice' => 'Front Office',
                                'pos'         => 'POS Sales',
                                'stores'      => 'Stores',
                                'banquet'     => 'Banquet',
                                'accounts'    => 'Accounts',
                                'logs'        => 'Staff Logs',
                                default       => ucfirst($sec),
                              };
                              $secIco = match($secKey) {
                                'frontoffice' => 'fa-desktop',
                                'pos'         => 'fa-utensils',
                                'stores'      => 'fa-boxes-stacked',
                                'banquet'     => 'fa-champagne-glasses',
                                'accounts'    => 'fa-file-invoice-dollar',
                                'logs'        => 'fa-clipboard-list',
                                default       => 'fa-circle-check',
                              };
                            @endphp
                            <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold border {{ $badgeClass }}">
                              <i class="fa-solid {{ $secIco }} pms-text-9px"></i> {{ $secLabel }}
                            </span>
                          @endforeach
                        @endif
                      </div>
                    @endif
                  </td>
                  <td class="pms-py-3 px-3 text-center">
                    <button type="button" 
                            onclick="toggleUserStatus({{ $u->id }})" 
                            {{ $isCurrent ? 'disabled title="Cannot deactivate yourself"' : '' }}
                            class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-pill pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-transition-all pms-cursor-pointer {{ $u->status === 'Active' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200 pms-hover-bg-emerald-100' : 'pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200 pms-hover-bg-rose-100' }} {{ $isCurrent ? 'pms-opacity-70 pms-cursor-not-allowed' : '' }}" 
                            id="status-btn-{{ $u->id }}">
                      <span class="pms-w-1-5 pms-h-1-5 rounded-pill {{ $u->status === 'Active' ? 'pms-bg-emerald-500' : 'pms-bg-rose-500' }}"></span>
                      <span id="status-text-{{ $u->id }}">{{ $u->status }}</span>
                    </button>
                  </td>
                  <td class="pms-py-3 px-3 text-end">
                    <div class="d-inline-flex align-items-center pms-gap-1-5 justify-content-end">
                      <button type="button" 
                              class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 d-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer" 
                              title="Edit User" 
                              onclick="openEditUserModal({{ $u->id }})">
                        <i class="fa-solid fa-pen pms-text-xs"></i>
                      </button>
                      @if(!$isCurrent && strtolower($u->email ?? '') !== 'admin@hotelsagarsonnet.com')
                        <button type="button" 
                                class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 d-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer" 
                                title="Delete User" 
                                onclick="deleteUser({{ $u->id }}, '{{ addslashes($u->name) }}')">
                          <i class="fa-solid fa-trash-can pms-text-xs"></i>
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-5 text-center pms-text-slate-400">
                    <div class="pms-w-12 pms-h-12 rounded-4 pms-bg-slate-100 pms-text-slate-400 d-flex align-items-center justify-content-center mx-auto pms-mb-3 pms-text-lg">
                      <i class="fa-solid fa-users-slash"></i>
                    </div>
                    <div class="fw-bold pms-text-slate-700 pms-text-sm">No user accounts found</div>
                    <p class="pms-text-xs pms-text-slate-400 mt-1">Try clearing filters or add a new user to the system.</p>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if($users->hasPages())
          <div class="p-3 border-top pms-border-slate-200-80 pms-bg-slate-50-50">
            {{ $users->links() }}
          </div>
        @endif

      </div>
    </section>
  </div>

</main>

<!-- ADD / EDIT USER MODAL -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none pms-transition-opacity" id="user-crud-modal">
  <div class="bg-white rounded-4 border pms-border-slate-200 shadow-lg w-100 pms-max-w-xl overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-200">
    
    <!-- Modal Header -->
    <div class="px-4 pms-py-4-5 pms-bg-slate-50-90 border-bottom pms-border-slate-200 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center pms-gap-2-5">
        <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-indigo-600 text-white d-flex align-items-center justify-content-center pms-text-sm shadow-sm fw-bold" id="modal-icon">
          <i class="fa-solid fa-user-plus"></i>
        </div>
        <div>
          <h3 class="pms-text-sm fw-bolder pms-text-slate-900 pms-tracking-tight" id="modal-title">Add New Employee Account</h3>
          <p class="pms-text-11px pms-text-slate-500 fw-medium pms-mt-0-5">Configure login credentials and assign module permissions.</p>
        </div>
      </div>
      <button type="button" class="pms-w-8 pms-h-8 rounded-3 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="closeUserModal()">
        <i class="fa-solid fa-xmark pms-text-sm"></i>
      </button>
    </div>

    <!-- Modal Form Body -->
    <form id="user-crud-form" onsubmit="handleUserSubmit(event)" class="p-4 pms-space-y-4">
      <input type="hidden" id="user-form-id" value="">
      
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
        <!-- Name -->
        <div class="pms-sm-col-span-2">
          <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-700 pms-mb-1-5">
            Full Employee Name <span class="pms-text-rose-500">*</span>
          </label>
          <div class="position-relative">
            <i class="fa-solid fa-user position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" id="user-name" name="name" required placeholder="e.g. Rahul Sharma" class="w-100 pms-h-10 pms-pl-9 pms-pr-3-5 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-100 pms-outline-none pms-transition-all">
          </div>
        </div>

        <!-- Email (Primary Login) -->
        <div>
          <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-700 pms-mb-1-5">
            Email Address (Login ID) <span class="pms-text-rose-500">*</span>
          </label>
          <div class="position-relative">
            <i class="fa-solid fa-envelope position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="email" id="user-email" name="email" required placeholder="e.g. staff@hotelsagarsonnet.com" class="w-100 pms-h-10 pms-pl-9 pms-pr-3-5 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-100 pms-outline-none pms-transition-all">
          </div>
          <p class="pms-text-10px pms-text-slate-400 mt-1">Staff will use this email address to log in.</p>
        </div>

        <!-- Password -->
        <div>
          <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-700 pms-mb-1-5">
            Password <span class="pms-text-rose-500" id="password-req-star">*</span>
          </label>
          <div class="position-relative">
            <i class="fa-solid fa-lock position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="password" id="user-password" name="password" placeholder="Set login password" class="w-100 pms-h-10 pms-pl-9 pms-pr-3-5 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-100 pms-outline-none pms-transition-all">
          </div>
          <p class="pms-text-10px pms-text-slate-400 mt-1" id="password-help-text">Minimum 4 characters.</p>
        </div>

        <!-- Role -->
        <div>
          <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-700 pms-mb-1-5">
            System Role <span class="pms-text-rose-500">*</span>
          </label>
          <select id="user-role" name="role" required onchange="handleRoleChange(this.value)" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-100 pms-outline-none pms-transition-all pms-cursor-pointer">
            <option value="staff" selected>Staff / Employee</option>
            <option value="admin">Administrator (Full Access)</option>
          </select>
        </div>

        <!-- Status -->
        <div>
          <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-700 pms-mb-1-5">
            Account Status <span class="pms-text-rose-500">*</span>
          </label>
          <select id="user-status" name="status" required class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-100 pms-outline-none pms-transition-all pms-cursor-pointer">
            <option value="Active" selected>Active (Can Login)</option>
            <option value="Inactive">Inactive (Disabled)</option>
          </select>
        </div>
      </div>

      <!-- Assigned Sections Box -->
      <div class="pt-2 border-top pms-border-slate-100" id="sections-container">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <div>
            <label class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-800 d-block">
              Assigned Sections (Views &amp; Modules) <span class="pms-text-rose-500">*</span>
            </label>
            <p class="pms-text-10px pms-text-slate-500">Select which views this employee can see and access. Unchecked sections are hidden.</p>
          </div>
          <button type="button" class="pms-text-10-5px fw-bold pms-text-indigo-600 pms-hover-text-indigo-800 pms-cursor-pointer" onclick="toggleAllSections()">
            Select All
          </button>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5" id="sections-checkboxes">
          @foreach($availableSections as $key => $sec)
            <label class="section-choice-card d-flex align-items-start pms-gap-3 pms-p-3 rounded-3 border pms-border-slate-200 pms-hover-border-indigo-300 pms-hover-bg-indigo-50-20 pms-cursor-pointer pms-transition-all user-select-none">
              <input type="checkbox" name="assigned_sections[]" value="{{ $key }}" class="section-checkbox pms-mt-0-5 pms-w-4 pms-h-4 pms-text-indigo-600 rounded-1 pms-border-slate-300 pms-focus-ring-indigo-500">
              <div class="pms-min-w-0">
                <div class="pms-text-xs fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-1-5">
                  <i class="fa-solid {{ $sec['icon'] }} pms-text-indigo-600"></i>
                  <span>{{ $sec['name'] }}</span>
                </div>
                <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5 lh-sm">
                  {{ $sec['desc'] }}
                </div>
              </div>
            </label>
          @endforeach
        </div>

        <div class="d-none pms-p-3 pms-bg-indigo-50-60 rounded-3 border pms-border-indigo-200 pms-text-xs pms-text-indigo-800 fw-semibold align-items-center gap-2 mt-2" id="admin-role-notice">
          <i class="fa-solid fa-circle-info pms-text-indigo-600"></i>
          <span>Administrator role automatically grants full, unrestricted access to all PMS modules &amp; master settings.</span>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="pt-3 border-top pms-border-slate-100 d-flex align-items-center justify-content-end pms-gap-3">
        <button type="button" class="pms-h-10 px-3 pms-text-xs fw-bold pms-text-slate-600 bg-white pms-hover-bg-slate-100 border pms-border-slate-200 rounded-3 pms-transition-all pms-cursor-pointer" onclick="closeUserModal()">
          Cancel
        </button>
        <button type="submit" class="pms-h-10 px-4 pms-text-xs fw-bold text-uppercase pms-tracking-wider text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 pms-active-bg-indigo-800 rounded-3 pms-transition-all shadow pms-shadow-indigo-600-20 d-flex align-items-center gap-2 pms-cursor-pointer" id="btn-save-user">
          <i class="fa-solid fa-check"></i> <span id="btn-save-user-text">Save User</span>
        </button>
      </div>
    </form>

  </div>
</div>

@push('scripts')
<script>
  const CSRF_TOKEN = '{{ csrf_token() }}';

  function openAddUserModal() {
    document.getElementById('user-form-id').value = '';
    document.getElementById('modal-title').textContent = 'Add New Employee Account';
    document.getElementById('modal-icon').innerHTML = '<i class="fa-solid fa-user-plus"></i>';
    document.getElementById('btn-save-user-text').textContent = 'Save User';
    document.getElementById('password-req-star').style.display = 'inline';
    document.getElementById('user-password').setAttribute('required', 'required');
    document.getElementById('password-help-text').textContent = 'Minimum 4 characters.';
    
    // Reset form fields
    document.getElementById('user-name').value = '';
    document.getElementById('user-email').value = '';
    document.getElementById('user-password').value = '';
    document.getElementById('user-role').value = 'staff';
    document.getElementById('user-status').value = 'Active';

    // Reset checkboxes
    document.querySelectorAll('.section-checkbox').forEach(cb => cb.checked = false);
    handleRoleChange('staff');

    const modal = document.getElementById('user-crud-modal');
    modal.classList.remove('d-none');
  }

  async function openEditUserModal(userId) {
    try {
      const res = await fetch(`{{ url('admin/users') }}/${userId}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!data.success || !data.user) {
        throw new Error('Failed to fetch user data');
      }

      const u = data.user;
      document.getElementById('user-form-id').value = u.id;
      document.getElementById('modal-title').textContent = `Edit User: ${u.name}`;
      document.getElementById('modal-icon').innerHTML = '<i class="fa-solid fa-user-pen"></i>';
      document.getElementById('btn-save-user-text').textContent = 'Update User';
      document.getElementById('password-req-star').style.display = 'none';
      document.getElementById('user-password').removeAttribute('required');
      document.getElementById('password-help-text').textContent = 'Leave empty to keep existing password.';

      document.getElementById('user-name').value = u.name || '';
      document.getElementById('user-email').value = u.email || '';
      document.getElementById('user-password').value = '';
      document.getElementById('user-role').value = u.role || 'staff';
      document.getElementById('user-status').value = u.status || 'Active';

      // Checkboxes
      const assigned = (u.assigned_sections || []).map(s => String(s).toLowerCase());
      document.querySelectorAll('.section-checkbox').forEach(cb => {
        cb.checked = assigned.includes(cb.value.toLowerCase()) || u.role === 'admin';
      });

      handleRoleChange(u.role || 'staff');

      const modal = document.getElementById('user-crud-modal');
      modal.classList.remove('d-none');
    } catch (err) {
      console.error(err);
      PmsAlert.toast('Failed to load user information', 'error');
    }
  }

  function closeUserModal() {
    const modal = document.getElementById('user-crud-modal');
    modal.classList.add('d-none');
  }

  function handleRoleChange(role) {
    const isAdm = role === 'admin';
    const notice = document.getElementById('admin-role-notice');
    const checkboxes = document.querySelectorAll('.section-checkbox');

    if (isAdm) {
      if (notice) notice.classList.remove('d-none');
      if (notice) notice.classList.add('d-flex');
      checkboxes.forEach(cb => {
        cb.checked = true;
        cb.disabled = true;
      });
    } else {
      if (notice) notice.classList.add('d-none');
      if (notice) notice.classList.remove('d-flex');
      checkboxes.forEach(cb => {
        cb.disabled = false;
      });
    }
  }

  function toggleAllSections() {
    const checkboxes = document.querySelectorAll('.section-checkbox:not(:disabled)');
    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
    checkboxes.forEach(cb => cb.checked = !allChecked);
  }

  async function handleUserSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('user-form-id').value;
    const isEdit = Boolean(id);

    const name = document.getElementById('user-name').value.trim();
    const email = document.getElementById('user-email').value.trim();
    const password = document.getElementById('user-password').value;
    const role = document.getElementById('user-role').value;
    const status = document.getElementById('user-status').value;

    const sections = [];
    document.querySelectorAll('.section-checkbox:checked').forEach(cb => sections.push(cb.value));

    if (role === 'staff' && sections.length === 0) {
      PmsAlert.toast('Please select at least one assigned section for this staff member!', 'warning');
      return;
    }

    const payload = {
      name,
      email,
      password: password || undefined,
      role,
      status,
      assigned_sections: sections
    };

    const url = isEdit ? `{{ url('admin/users') }}/${id}` : `{{ route('admin.users.store') }}`;
    const method = isEdit ? 'PUT' : 'POST';

    const saveBtn = document.getElementById('btn-save-user');
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    try {
      const res = await fetch(url, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN
        },
        body: JSON.stringify(payload)
      });

      const data = await res.json();
      if (!res.ok || !data.success) {
        let msg = data.message || 'Validation error';
        if (data.errors) {
          msg = Object.values(data.errors).flat().join('<br>');
        }
        Swal.fire({
          icon: 'error',
          title: 'Unable to Save User',
          html: msg,
          confirmButtonColor: '#4f46e5'
        });
        return;
      }

      PmsAlert.toast(data.message || 'User saved successfully!', 'success');
      closeUserModal();
      setTimeout(() => window.location.reload(), 400);

    } catch (err) {
      console.error(err);
      PmsAlert.toast('Network error occurred while saving user', 'error');
    } finally {
      saveBtn.disabled = false;
      saveBtn.innerHTML = '<i class="fa-solid fa-check"></i> <span id="btn-save-user-text">Save User</span>';
    }
  }

  async function toggleUserStatus(userId) {
    try {
      const res = await fetch(`{{ url('admin/users') }}/${userId}/toggle-status`, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN
        }
      });
      const data = await res.json();
      if (!data.success) {
        PmsAlert.toast(data.message || 'Failed to update status', 'warning');
        return;
      }

      PmsAlert.toast(data.message, 'success');
      const btn = document.getElementById(`status-btn-${userId}`);
      const txt = document.getElementById(`status-text-${userId}`);
      if (btn && txt) {
        txt.textContent = data.status;
        if (data.status === 'Active') {
          btn.className = btn.className.replace('pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200 pms-hover-bg-rose-100', 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200 pms-hover-bg-emerald-100');
          btn.querySelector('span:first-child').className = 'pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500';
        } else {
          btn.className = btn.className.replace('pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200 pms-hover-bg-emerald-100', 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200 pms-hover-bg-rose-100');
          btn.querySelector('span:first-child').className = 'pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-rose-500';
        }
      }
    } catch (e) {
      console.error(e);
      PmsAlert.toast('Network error updating status', 'error');
    }
  }

  function deleteUser(userId, userName) {
    Swal.fire({
      title: 'Delete User Account?',
      html: `Are you sure you want to delete employee <strong>${userName}</strong>?<br><span class="pms-text-rose-500 pms-text-xs">This user will immediately lose access to the PMS system.</span>`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#e11d48',
      cancelButtonColor: '#64748b',
      confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Yes, Delete',
      cancelButtonText: 'Cancel',
      reverseButtons: true
    }).then(async res => {
      if (res.isConfirmed) {
        try {
          const resp = await fetch(`{{ url('admin/users') }}/${userId}`, {
            method: 'DELETE',
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': CSRF_TOKEN
            }
          });
          const d = await resp.json();
          if (!d.success) {
            Swal.fire('Error', d.message || 'Failed to delete user', 'error');
            return;
          }

          PmsAlert.toast(d.message, 'success');
          const row = document.getElementById(`user-row-${userId}`);
          if (row) row.remove();
        } catch (e) {
          console.error(e);
          PmsAlert.toast('Network error deleting user', 'error');
        }
      }
    });
  }
</script>
@endpush

@endsection

