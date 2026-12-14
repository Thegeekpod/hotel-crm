@extends('frontoffice.layouts.app')

@section('title', ($category ? 'Edit Menu Category' : 'Create Menu Category') . ' - Restaurant Store')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 pms-max-w-2xl mx-auto d-flex flex-column gap-3 pms-page-container">

    <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm d-flex align-items-center pms-gap-3">
      <a href="{{ route('stores.index') }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors">
        <i class="fa-solid fa-arrow-left"></i>
      </a>
      <div>
        <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0 d-flex align-items-center gap-2">
          <i class="fa-solid fa-folder-plus pms-text-indigo-600"></i>
          {{ $category ? 'Edit Menu Category' : 'Create Menu Category' }}
        </h1>
        <p class="pms-text-xs pms-text-slate-500 m-0 pms-mt-0-5">Organize POS dishes into clean menu sections.</p>
      </div>
    </div>

    <div class="bg-white border pms-border-slate-200-80 rounded-4 pms-p-5 pms-sm-p-6 shadow-sm">
      <form onsubmit="submitMenuCategoryPage(event)" class="pms-space-y-4">
        <input type="hidden" id="cat-id" value="{{ $category?->id ?? '' }}">

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Menu Name *</label>
          <input type="text" id="cat-name" value="{{ $category?->name ?? '' }}" class="pms-h-10 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required placeholder="e.g. Biryani & Rice, Tandoori Breads">
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Short Code (Optional)</label>
          <input type="text" id="cat-code" value="{{ $category?->code ?? '' }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="e.g. BIR, BREAD">
        </div>

        @if($category)
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Status *</label>
          <select id="cat-status" class="pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
            <option value="Active" {{ $category->status === 'Active' ? 'selected' : '' }}>Active</option>
            <option value="Inactive" {{ $category->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
          </select>
        </div>
        @endif

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Description (Optional)</label>
          <textarea id="cat-desc" class="pms-p-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" rows="2" placeholder="Brief notes about this menu section...">{{ $category?->description ?? '' }}</textarea>
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 pms-pt-3 border-top pms-border-slate-200">
          <a href="{{ route('stores.index') }}" class="d-inline-flex align-items-center pms-h-9-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm">Cancel</a>
          <button type="submit" id="btn-save-cat" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 pms-px-5 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-save"></i> Save Menu
          </button>
        </div>
      </form>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  async function submitMenuCategoryPage(e) {
    e.preventDefault();
    const id = document.getElementById('cat-id').value;
    const payload = {
      name: document.getElementById('cat-name').value.trim(),
      code: document.getElementById('cat-code').value.trim(),
      description: document.getElementById('cat-desc').value.trim(),
    };
    if (id) {
      payload.status = document.getElementById('cat-status')?.value || 'Active';
    }

    const btn = document.getElementById('btn-save-cat');
    btn.disabled = true;
    try {
      const url = id ? `{{ url('stores/categories') }}/${id}` : `{{ route('stores.categories.store') }}`;
      const method = id ? 'PUT' : 'POST';
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Saved!', text: data.message }).then(() => {
          window.location.href = '{{ route('stores.index') }}';
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Could not save category.' });
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
    } finally {
      btn.disabled = false;
    }
  }
</script>
@endpush
