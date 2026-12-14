@extends('frontoffice.layouts.app')

@section('title', ($item ? 'Edit Food Dish' : 'Add Food Dish') . ' - Restaurant Store')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- Top Header Bar -->
    <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3">
        <a href="{{ route('stores.index') }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
          <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0 d-flex align-items-center gap-2">
            <i class="fa-solid {{ $item ? 'fa-pen-to-square pms-text-indigo-600' : 'fa-circle-plus pms-text-emerald-600' }}"></i>
            {{ $item ? 'Edit Food Dish & Recipe' : 'Add Food Dish & Ingredient Recipe' }}
          </h1>
          <p class="pms-text-xs pms-text-slate-500 m-0 pms-mt-0-5">Configure dish pricing, category, and exact raw kitchen ingredients needed per <strong>1 plate</strong>.</p>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="{{ route('stores.raw.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 rounded-3 pms-transition-all">
          <i class="fa-solid fa-cubes"></i> Raw Materials
        </a>
        <a href="{{ route('stores.raw.create') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-amber-800 pms-bg-amber-50 pms-hover-bg-amber-100 border pms-border-amber-200 rounded-3 pms-transition-all">
          <i class="fa-solid fa-plus"></i> New Raw Material
        </a>
      </div>
    </div>

    <!-- Full-Width 2-Column Form Layout -->
    <form id="form-food-item" onsubmit="submitFoodItemPage(event)">
      <input type="hidden" id="item-id" value="{{ $item?->id ?? '' }}">

      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:16px; align-items:start;">

        <!-- LEFT CARD: Basic Dish Info -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 pms-p-5 shadow-sm pms-space-y-4">
          <div class="pms-pb-3 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs"><i class="fa-solid fa-utensils"></i></span>
            <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-800 m-0">Dish Details &amp; Pricing</h2>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px;">
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Dish Name *</label>
              <input type="text" id="item-name" value="{{ $item?->name ?? '' }}" class="pms-h-10 pms-px-3 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required placeholder="e.g. Mughlai Chicken Biriyani">
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Dish Code / SKU</label>
              <input type="text" id="item-code" value="{{ $item?->code ?? '' }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="e.g. MC-01">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:12px;">
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider m-0">Menu Category *</label>
                <a href="{{ route('stores.categories.create') }}" class="pms-text-10-5px fw-bold pms-text-indigo-600 pms-hover-underline">+ New Menu</a>
              </div>
              <select id="item-category" class="pms-h-10 pms-px-3 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required>
                <option value="" disabled {{ !$item ? 'selected' : '' }}>-- Select Category --</option>
                @foreach($categories as $c)
                  <option value="{{ $c->name }}" {{ ($item?->category === $c->name) ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Selling Price (₹) *</label>
              <input type="number" id="item-price" value="{{ $item?->price ?? '' }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0" step="any" placeholder="e.g. 250">
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Low Plate Alert *</label>
              <input type="number" id="item-min-alert" value="{{ $item?->min_alert_plates ?? 10 }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="1" step="1">
            </div>
          </div>

          @if($item)
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Status *</label>
            <select id="item-status" class="pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white w-100">
              <option value="Active" {{ $item->status === 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ $item->status === 'Inactive' ? 'selected' : '' }}>Inactive</option>
              <option value="Out of Stock" {{ $item->status === 'Out of Stock' ? 'selected' : '' }}>Out of Stock</option>
            </select>
          </div>
          @endif

          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Description (Optional)</label>
            <textarea id="item-desc" class="pms-p-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" rows="3" placeholder="Brief preparation notes...">{{ $item?->description ?? '' }}</textarea>
          </div>
        </div>

        <!-- RIGHT CARD: 1-Plate Recipe & Live Stock Yield -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 pms-p-5 shadow-sm pms-space-y-4">
          <div class="pms-pb-3 border-bottom pms-border-slate-100 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
              <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs"><i class="fa-solid fa-mortar-pestle"></i></span>
              <div>
                <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-800 m-0">1 Plate Recipe Ingredients</h2>
                <p class="pms-text-11px pms-text-slate-500 m-0">Raw material quantity required to prepare <strong>1 plate</strong>.</p>
              </div>
            </div>
            <button type="button" onclick="addRecipeRow()" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 rounded-3 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-text-xs fw-bold pms-cursor-pointer shadow-sm">
              <i class="fa-solid fa-plus"></i> Add Ingredient
            </button>
          </div>

          <div id="recipe-rows-container" class="pms-space-y-2-5">
            <!-- Dynamic recipe rows -->
          </div>

          <!-- Live Ready Plates Banner -->
          <div class="pms-bg-emerald-50-80 border pms-border-emerald-200 rounded-3 pms-p-3-5 d-flex align-items-center justify-content-between pms-gap-3">
            <div class="d-flex align-items-center pms-gap-2-5">
              <div class="pms-w-9 pms-h-9 rounded-2 pms-bg-emerald-600 text-white d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
                <i class="fa-solid fa-bowl-food"></i>
              </div>
              <div>
                <div class="pms-text-10px fw-bold text-uppercase pms-text-emerald-700">Estimated Ready Plates ("Kota Plate Hobe")</div>
                <div class="pms-text-11px pms-text-emerald-800-80" id="live-limiting-note">Add ingredients &amp; per-plate qty</div>
              </div>
            </div>
            <div class="pms-text-xl fw-bolder font-monospace pms-text-emerald-700 flex-shrink-0" id="live-ready-plates">0 Plates</div>
          </div>

          <div class="d-flex justify-content-end align-items-center gap-2 pms-pt-3 border-top pms-border-slate-100">
            <a href="{{ route('stores.index') }}" class="d-inline-flex align-items-center pms-h-9-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm">Cancel</a>
            <button type="submit" id="btn-save-item" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 pms-px-5 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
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
    row.className = 'recipe-row pms-bg-slate-50-70 pms-p-3 rounded-3 border pms-border-slate-200-80';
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
        <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Raw Material *</label>
        <select class="rc-raw pms-h-9 pms-px-2-5 pms-text-xs fw-medium rounded-2 border pms-border-slate-200 bg-white w-100" required onchange="onRecipeRawChange(this)">
          ${optionsHtml}
        </select>
      </div>
      <div style="flex:1 1 100px; min-width:90px;">
        <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Per 1 Plate Qty *</label>
        <input type="number" class="rc-qty pms-h-9 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-200 bg-white w-100" required min="0.001" step="any" placeholder="e.g. 200" value="${qtyVal}" oninput="recalcLivePlates()">
      </div>
      <div style="flex:1 1 90px; min-width:80px;">
        <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Unit *</label>
        <select class="rc-unit pms-h-9 pms-px-2-5 pms-text-xs fw-medium rounded-2 border pms-border-slate-200 bg-white w-100" required onchange="recalcLivePlates()">
          <option value="gm" ${unitVal === 'gm' ? 'selected' : ''}>gm</option>
          <option value="Kg" ${unitVal === 'Kg' ? 'selected' : ''}>Kg</option>
          <option value="ml" ${unitVal === 'ml' ? 'selected' : ''}>ml</option>
          <option value="Liters" ${unitVal === 'Liters' ? 'selected' : ''}>Liters</option>
          <option value="pcs" ${unitVal === 'pcs' || unitVal === 'Pcs' ? 'selected' : ''}>pcs</option>
          <option value="Packets" ${unitVal === 'Packets' ? 'selected' : ''}>Packets</option>
        </select>
      </div>
      <div style="flex:0 0 auto;">
        <button type="button" onclick="this.closest('.recipe-row').remove(); recalcLivePlates();" class="pms-w-9 pms-h-9 rounded-2 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-600 d-flex align-items-center justify-content-center pms-cursor-pointer border pms-border-rose-200-70" title="Remove">
          <i class="fa-solid fa-trash-can pms-text-xs"></i>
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
