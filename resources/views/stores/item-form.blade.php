@extends('frontoffice.layouts.app')

@section('title', ($item ? 'Edit Food Dish' : 'Add Food Dish') . ' - Restaurant Store')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full max-w-4xl mx-auto flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <a href="{{ route('stores.index') }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
          <h1 class="text-base sm:text-lg font-extrabold text-slate-900 m-0 flex items-center gap-2">
            <i class="fa-solid {{ $item ? 'fa-pen-to-square text-indigo-600' : 'fa-circle-plus text-emerald-600' }}"></i>
            {{ $item ? 'Edit Food Dish & Recipe' : 'Add Food Dish & Ingredient Recipe' }}
          </h1>
          <p class="text-xs text-slate-500 m-0 mt-0.5">Define which raw kitchen ingredients and exact grams/ml/pcs are needed to make <strong>1 plate</strong>.</p>
        </div>
      </div>
      <a href="{{ route('stores.raw.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3 text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl transition-all">
        <i class="fa-solid fa-cubes"></i> + New Raw Material
      </a>
    </div>

    <!-- Form Card -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
      <form id="form-food-item" onsubmit="submitFoodItemPage(event)" class="space-y-5">
        <input type="hidden" id="item-id" value="{{ $item?->id ?? '' }}">

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
          <div class="sm:col-span-3">
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Dish Name *</label>
            <input type="text" id="item-name" value="{{ $item?->name ?? '' }}" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required placeholder="e.g. Mughlai Chicken Biriyani">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Emoji Icon</label>
            <input type="text" id="item-emoji" value="{{ $item?->emoji ?? '🍽️' }}" class="h-10 px-3 text-base text-center rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="🍗">
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Menu Category *</label>
            <select id="item-category" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full cursor-pointer" required>
              <option value="" disabled {{ !$item ? 'selected' : '' }}>-- Select Category --</option>
              @foreach($categories as $c)
                <option value="{{ $c->name }}" {{ ($item?->category === $c->name) ? 'selected' : '' }}>{{ $c->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Selling Price (₹) *</label>
            <input type="number" id="item-price" value="{{ $item?->price ?? '' }}" class="h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required min="0" step="any" placeholder="450">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Dish Code / SKU</label>
            <input type="text" id="item-code" value="{{ $item?->code ?? '' }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="MC-01">
          </div>
        </div>

        <!-- Multi-Ingredient Recipe Section -->
        <div class="bg-slate-50/80 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-slate-200/80">
            <div>
              <div class="text-xs font-extrabold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-mortar-pestle text-emerald-600"></i>
                1 Plate Recipe Ingredients (Raw Material per Plate)
              </div>
              <p class="text-[11px] text-slate-500 m-0 mt-0.5">Select raw materials and enter how many grams / ml / pcs are required for <strong>1 plate</strong>.</p>
            </div>
            <button type="button" onclick="addRecipeRow()" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer shadow-2xs">
              <i class="fa-solid fa-plus"></i> Add Ingredient
            </button>
          </div>

          <div id="recipe-rows-container" class="space-y-2.5">
            <!-- Dynamic recipe rows -->
          </div>

          <!-- Live Calculated Yield Preview -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 border-t border-slate-200/80">
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3">
              <div class="text-[10px] font-extrabold uppercase text-emerald-700">Estimated Ready Plates</div>
              <div class="text-xl font-black font-mono text-emerald-700 mt-0.5" id="live-ready-plates">0 Plates</div>
              <div class="text-[10px] text-emerald-700/80" id="live-limiting-note">Calculated from raw kitchen stock</div>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Low Plate Alert Below *</label>
              <input type="number" id="item-min-alert" value="{{ $item?->min_alert_plates ?? 10 }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required min="1" step="1">
            </div>
            @if($item)
            <div>
              <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Status *</label>
              <select id="item-status" class="h-10 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full">
                <option value="Active" {{ $item->status === 'Active' ? 'selected' : '' }}>Active</option>
                <option value="Inactive" {{ $item->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="Out of Stock" {{ $item->status === 'Out of Stock' ? 'selected' : '' }}>Out of Stock</option>
              </select>
            </div>
            @endif
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Description (Optional)</label>
          <textarea id="item-desc" class="p-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" rows="2" placeholder="Brief preparation notes...">{{ $item?->description ?? '' }}</textarea>
        </div>

        <div class="flex justify-end items-center gap-2 pt-3 border-t border-slate-200">
          <a href="{{ route('stores.index') }}" class="inline-flex items-center h-9.5 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs">Cancel</a>
          <button type="submit" id="btn-save-item" class="inline-flex items-center gap-1.5 h-9.5 px-5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-save"></i> {{ $item ? 'Update Food Dish' : 'Save Food Dish' }}
          </button>
        </div>
      </form>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  const rawMaterialsData = @json($rawMaterials);
  const existingIngredients = @json($item?->ingredients ?? []);

  function convertToBase(qty, fromUnit, toUnit) {
    const f = String(fromUnit || '').toLowerCase().trim();
    const t = String(toUnit || '').toLowerCase().trim();
    if (!f || !t || f === t) return qty;
    const gms = ['gm', 'g', 'gram', 'grams'];
    const kgs = ['kg', 'kgs', 'kilogram', 'kilograms'];
    const mls = ['ml', 'milliliter', 'milliliters'];
    const ltrs = ['l', 'liter', 'liters', 'litre', 'litres'];
    if (gms.includes(f) && kgs.includes(t)) return qty / 1000;
    if (kgs.includes(f) && gms.includes(t)) return qty * 1000;
    if (mls.includes(f) && ltrs.includes(t)) return qty / 1000;
    if (ltrs.includes(f) && mls.includes(t)) return qty * 1000;
    return qty;
  }

  function defaultPlateUnitFor(rawUnit) {
    const u = String(rawUnit || '').toLowerCase();
    if (['kg', 'kgs'].includes(u)) return 'gm';
    if (['l', 'liter', 'liters'].includes(u)) return 'ml';
    return 'pcs';
  }

  function addRecipeRow(preset = null) {
    const container = document.getElementById('recipe-rows-container');
    const row = document.createElement('div');
    row.className = 'recipe-row grid grid-cols-1 sm:grid-cols-12 gap-2 items-end bg-white p-3 rounded-xl border border-slate-200/80';

    let optionsHtml = '<option value="">-- Select Raw Material --</option>';
    rawMaterialsData.forEach(rm => {
      const sel = (preset && Number(preset.store_item_id) === Number(rm.id)) ? 'selected' : '';
      optionsHtml += `<option value="${rm.id}" data-stock="${rm.current_stock}" data-unit="${rm.unit}" ${sel}>${rm.name} (In Stock: ${Number(rm.current_stock).toFixed(2)} ${rm.unit})</option>`;
    });

    const qtyVal = preset ? preset.quantity_per_plate : '';
    const unitVal = preset ? preset.unit : 'gm';

    row.innerHTML = `
      <div class="sm:col-span-5">
        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Raw Material *</label>
        <select class="rc-raw h-9 px-2.5 text-xs font-medium rounded-lg border border-slate-200 bg-white w-full" required onchange="onRecipeRawChange(this)">
          ${optionsHtml}
        </select>
      </div>
      <div class="sm:col-span-3">
        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Per 1 Plate Qty *</label>
        <input type="number" class="rc-qty h-9 px-2.5 text-xs font-mono font-bold rounded-lg border border-slate-200 bg-white w-full" required min="0.001" step="any" placeholder="e.g. 200" value="${qtyVal}" oninput="recalcLivePlates()">
      </div>
      <div class="sm:col-span-3">
        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Unit *</label>
        <select class="rc-unit h-9 px-2.5 text-xs font-medium rounded-lg border border-slate-200 bg-white w-full" required onchange="recalcLivePlates()">
          <option value="gm" ${unitVal === 'gm' ? 'selected' : ''}>gm</option>
          <option value="Kg" ${unitVal === 'Kg' ? 'selected' : ''}>Kg</option>
          <option value="ml" ${unitVal === 'ml' ? 'selected' : ''}>ml</option>
          <option value="Liters" ${unitVal === 'Liters' ? 'selected' : ''}>Liters</option>
          <option value="pcs" ${unitVal === 'pcs' || unitVal === 'Pcs' ? 'selected' : ''}>pcs</option>
          <option value="Packets" ${unitVal === 'Packets' ? 'selected' : ''}>Packets</option>
        </select>
      </div>
      <div class="sm:col-span-1 flex justify-end">
        <button type="button" onclick="this.closest('.recipe-row').remove(); recalcLivePlates();" class="w-9 h-9 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer" title="Remove">
          <i class="fa-solid fa-trash-can text-xs"></i>
        </button>
      </div>
    `;

    container.appendChild(row);
    recalcLivePlates();
  }

  function onRecipeRawChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    const rawUnit = opt ? opt.getAttribute('data-unit') : '';
    const unitSel = sel.closest('.recipe-row').querySelector('.rc-unit');
    if (rawUnit && unitSel) {
      unitSel.value = defaultPlateUnitFor(rawUnit);
    }
    recalcLivePlates();
  }

  function recalcLivePlates() {
    let minPlates = null;
    let limitingName = '';

    document.querySelectorAll('.recipe-row').forEach(row => {
      const sel = row.querySelector('.rc-raw');
      const qty = parseFloat(row.querySelector('.rc-qty')?.value || 0);
      const unit = row.querySelector('.rc-unit')?.value || '';
      const opt = sel?.options[sel.selectedIndex];
      if (!sel?.value || qty <= 0 || !opt) return;

      const stock = parseFloat(opt.getAttribute('data-stock') || 0);
      const rawUnit = opt.getAttribute('data-unit') || '';
      const availInRecipeUnit = convertToBase(stock, rawUnit, unit);
      const plates = Math.floor((availInRecipeUnit + 1e-9) / qty);

      if (minPlates === null || plates < minPlates) {
        minPlates = plates;
        limitingName = opt.text.split('(')[0].trim();
      }
    });

    const el = document.getElementById('live-ready-plates');
    const note = document.getElementById('live-limiting-note');
    if (minPlates === null) {
      el.textContent = '0 Plates';
      note.textContent = 'Add ingredients & per-plate qty to calculate';
    } else {
      el.textContent = `${minPlates} Plates`;
      note.textContent = limitingName ? `Limited by ${limitingName} stock` : 'Calculated from raw kitchen stock';
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    if (existingIngredients && existingIngredients.length > 0) {
      existingIngredients.forEach(ing => addRecipeRow(ing));
    } else {
      addRecipeRow();
    }
  });

  async function submitFoodItemPage(e) {
    e.preventDefault();
    const id = document.getElementById('item-id').value;
    const ingredients = [];
    document.querySelectorAll('.recipe-row').forEach(row => {
      const store_item_id = row.querySelector('.rc-raw')?.value;
      const quantity_per_plate = parseFloat(row.querySelector('.rc-qty')?.value || 0);
      const unit = row.querySelector('.rc-unit')?.value;
      if (store_item_id && quantity_per_plate > 0) {
        ingredients.push({ store_item_id, quantity_per_plate, unit });
      }
    });

    if (ingredients.length === 0) {
      Swal.fire({ icon: 'warning', title: 'Recipe Required', text: 'Please add at least one raw material with per-plate quantity.' });
      return;
    }

    const payload = {
      name: document.getElementById('item-name').value.trim(),
      emoji: document.getElementById('item-emoji').value.trim() || '🍽️',
      category: document.getElementById('item-category').value,
      price: parseFloat(document.getElementById('item-price').value),
      code: document.getElementById('item-code').value.trim(),
      min_alert_plates: parseInt(document.getElementById('item-min-alert').value || 10),
      description: document.getElementById('item-desc').value.trim(),
      ingredients: ingredients,
    };
    if (id) {
      payload.status = document.getElementById('item-status')?.value || 'Active';
    }

    const btn = document.getElementById('btn-save-item');
    btn.disabled = true;
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';

    try {
      const url = id ? `{{ url('stores/items') }}/${id}` : `{{ route('stores.items.store') }}`;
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
        Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Validation failed.' });
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error while saving dish.' });
    } finally {
      btn.disabled = false;
      btn.innerHTML = origHtml;
    }
  }
</script>
@endpush
