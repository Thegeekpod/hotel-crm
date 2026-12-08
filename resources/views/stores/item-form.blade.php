@extends('frontoffice.layouts.app')

@section('title', ($item ? 'Edit Food Dish' : 'Add Food Dish') . ' - Restaurant Store')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Top Header Bar -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <a href="{{ route('stores.index') }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
          <h1 class="text-base sm:text-lg font-extrabold text-slate-900 m-0 flex items-center gap-2">
            <i class="fa-solid {{ $item ? 'fa-pen-to-square text-indigo-600' : 'fa-circle-plus text-emerald-600' }}"></i>
            {{ $item ? 'Edit Food Dish & Recipe' : 'Add Food Dish & Ingredient Recipe' }}
          </h1>
          <p class="text-xs text-slate-500 m-0 mt-0.5">Configure dish pricing, category, and exact raw kitchen ingredients needed per <strong>1 plate</strong>.</p>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <a href="{{ route('stores.raw.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition-all">
          <i class="fa-solid fa-cubes"></i> Raw Materials
        </a>
        <a href="{{ route('stores.raw.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl transition-all">
          <i class="fa-solid fa-plus"></i> New Raw Material
        </a>
      </div>
    </div>

    <!-- Full-Width 2-Column Form Layout -->
    <form id="form-food-item" onsubmit="submitFoodItemPage(event)">
      <input type="hidden" id="item-id" value="{{ $item?->id ?? '' }}">

      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:16px; align-items:start;">

        <!-- LEFT CARD: Basic Dish Info -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs space-y-4">
          <div class="pb-3 border-b border-slate-100 flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs"><i class="fa-solid fa-utensils"></i></span>
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 m-0">Dish Details &amp; Pricing</h2>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px;">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Dish Name *</label>
              <input type="text" id="item-name" value="{{ $item?->name ?? '' }}" class="h-10 px-3 text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full" required placeholder="e.g. Mughlai Chicken Biriyani">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Dish Code / SKU</label>
              <input type="text" id="item-code" value="{{ $item?->code ?? '' }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="e.g. MC-01">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:12px;">
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider m-0">Menu Category *</label>
                <a href="{{ route('stores.categories.create') }}" class="text-[10.5px] font-bold text-indigo-600 hover:underline">+ New Menu</a>
              </div>
              <select id="item-category" class="h-10 px-3 text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full cursor-pointer" required>
                <option value="" disabled {{ !$item ? 'selected' : '' }}>-- Select Category --</option>
                @foreach($categories as $c)
                  <option value="{{ $c->name }}" {{ ($item?->category === $c->name) ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Selling Price (₹) *</label>
              <input type="number" id="item-price" value="{{ $item?->price ?? '' }}" class="h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full" required min="0" step="any" placeholder="e.g. 250">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Low Plate Alert *</label>
              <input type="number" id="item-min-alert" value="{{ $item?->min_alert_plates ?? 10 }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full" required min="1" step="1">
            </div>
          </div>

          @if($item)
          <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Status *</label>
            <select id="item-status" class="h-10 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white w-full">
              <option value="Active" {{ $item->status === 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ $item->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
              <option value="Out of Stock" {{ $item->status === 'Out of Stock' ? 'selected' : '' }}>Out of Stock</option>
            </select>
          </div>
          @endif

          <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Description (Optional)</label>
            <textarea id="item-desc" class="p-3 text-xs font-medium rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full" rows="3" placeholder="Brief preparation notes...">{{ $item?->description ?? '' }}</textarea>
          </div>
        </div>

        <!-- RIGHT CARD: 1-Plate Recipe & Live Stock Yield -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs space-y-4">
          <div class="pb-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
              <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-mortar-pestle"></i></span>
              <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-800 m-0">1 Plate Recipe Ingredients</h2>
                <p class="text-[11px] text-slate-500 m-0">Raw material quantity required to prepare <strong>1 plate</strong>.</p>
              </div>
            </div>
            <button type="button" onclick="addRecipeRow()" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer shadow-2xs">
              <i class="fa-solid fa-plus"></i> Add Ingredient
            </button>
          </div>

          <div id="recipe-rows-container" class="space-y-2.5">
            <!-- Dynamic recipe rows -->
          </div>

          <!-- Live Ready Plates Banner -->
          <div class="bg-emerald-50/80 border border-emerald-200 rounded-xl p-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
              <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-bowl-food"></i>
              </div>
              <div>
                <div class="text-[10px] font-extrabold uppercase text-emerald-700">Estimated Ready Plates ("Kota Plate Hobe")</div>
                <div class="text-[11px] text-emerald-800/80" id="live-limiting-note">Add ingredients &amp; per-plate qty</div>
              </div>
            </div>
            <div class="text-xl font-black font-mono text-emerald-700 shrink-0" id="live-ready-plates">0 Plates</div>
          </div>

          <div class="flex justify-end items-center gap-2 pt-3 border-t border-slate-100">
            <a href="{{ route('stores.index') }}" class="inline-flex items-center h-9.5 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs">Cancel</a>
            <button type="submit" id="btn-save-item" class="inline-flex items-center gap-1.5 h-9.5 px-5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all shadow-xs cursor-pointer">
              <i class="fa-solid fa-save"></i> {{ $item ? 'Update Food Dish' : 'Save Food Dish' }}
            </button>
          </div>
        </div>

      </div>
    </form>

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
    row.className = 'recipe-row bg-slate-50/70 p-3 rounded-xl border border-slate-200/80';
    row.style.cssText = 'display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;';

    let optionsHtml = '<option value="">-- Select Raw Material --</option>';
    rawMaterialsData.forEach(rm => {
      const sel = (preset && Number(preset.store_item_id) === Number(rm.id)) ? 'selected' : '';
      optionsHtml += `<option value="${rm.id}" data-stock="${rm.current_stock}" data-unit="${rm.unit}" ${sel}>${rm.name} (${Number(rm.current_stock).toFixed(2)} ${rm.unit})</option>`;
    });

    const qtyVal = preset ? preset.quantity_per_plate : '';
    const unitVal = preset ? preset.unit : 'gm';

    row.innerHTML = `
      <div style="flex:2 1 190px; min-width:150px;">
        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Raw Material *</label>
        <select class="rc-raw h-9 px-2.5 text-xs font-medium rounded-lg border border-slate-200 bg-white w-full" required onchange="onRecipeRawChange(this)">
          ${optionsHtml}
        </select>
      </div>
      <div style="flex:1 1 100px; min-width:90px;">
        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Per 1 Plate Qty *</label>
        <input type="number" class="rc-qty h-9 px-2.5 text-xs font-mono font-bold rounded-lg border border-slate-200 bg-white w-full" required min="0.001" step="any" placeholder="e.g. 200" value="${qtyVal}" oninput="recalcLivePlates()">
      </div>
      <div style="flex:1 1 90px; min-width:80px;">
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
      <div style="flex:0 0 auto;">
        <button type="button" onclick="this.closest('.recipe-row').remove(); recalcLivePlates();" class="w-9 h-9 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer border border-rose-200/70" title="Remove">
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
      note.textContent = 'Add ingredients & per-plate qty';
    } else {
      el.textContent = `${minPlates} Plates`;
      note.textContent = limitingName ? `Limited by ${limitingName} stock` : 'Calculated from raw stock';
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
