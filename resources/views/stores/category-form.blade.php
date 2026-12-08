@extends('frontoffice.layouts.app')

@section('title', ($category ? 'Edit Menu Category' : 'Create Menu Category') . ' - Restaurant Store')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full max-w-2xl mx-auto flex flex-col gap-4 pms-page-container">

    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex items-center gap-3">
      <a href="{{ route('stores.index') }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors">
        <i class="fa-solid fa-arrow-left"></i>
      </a>
      <div>
        <h1 class="text-base sm:text-lg font-extrabold text-slate-900 m-0 flex items-center gap-2">
          <i class="fa-solid fa-folder-plus text-indigo-600"></i>
          {{ $category ? 'Edit Menu Category' : 'Create Menu Category' }}
        </h1>
        <p class="text-xs text-slate-500 m-0 mt-0.5">Organize POS dishes into clean menu sections.</p>
      </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
      <form onsubmit="submitMenuCategoryPage(event)" class="space-y-4">
        <input type="hidden" id="cat-id" value="{{ $category?->id ?? '' }}">

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Menu Name *</label>
          <input type="text" id="cat-name" value="{{ $category?->name ?? '' }}" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required placeholder="e.g. Biryani & Rice, Tandoori Breads">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Short Code (Optional)</label>
          <input type="text" id="cat-code" value="{{ $category?->code ?? '' }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="e.g. BIR, BREAD">
        </div>

        @if($category)
        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Status *</label>
          <select id="cat-status" class="h-10 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-white w-full">
            <option value="Active" {{ $category->status === 'Active' ? 'selected' : '' }}>Active</option>
            <option value="Inactive" {{ $category->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
          </select>
        </div>
        @endif

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Description (Optional)</label>
          <textarea id="cat-desc" class="p-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" rows="2" placeholder="Brief notes about this menu section...">{{ $category?->description ?? '' }}</textarea>
        </div>

        <div class="flex justify-end items-center gap-2 pt-3 border-t border-slate-200">
          <a href="{{ route('stores.index') }}" class="inline-flex items-center h-9.5 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs">Cancel</a>
          <button type="submit" id="btn-save-cat" class="inline-flex items-center gap-1.5 h-9.5 px-5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer">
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
