@extends('frontoffice.layouts.app')

@section('title', 'Add Banquet Menu - ' . $booking->booking_number)

@push('styles')
<style>
  .bnq-pos-table { width: 100%; border-collapse: collapse; }
  .bnq-pos-table th, .bnq-pos-table td { border: 1px solid #e2e8f0 !important; vertical-align: middle; }
  .bnq-pos-table thead th { background: #f8fafc; border-bottom: 1.5px solid #cbd5e1 !important; }
</style>
@endpush

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-5 pms-space-y-4">

  <!-- Top Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <a href="{{ route('banquet.hall-bookings.show', $booking->id) }}" class="pms-w-8-5 pms-h-8-5 rounded-3 bg-white border pms-border-slate-200-80 d-flex align-items-center justify-content-center pms-text-slate-700 text-decoration-none shadow-sm">
        <i class="fa-solid fa-arrow-left pms-text-xs"></i>
      </a>
      <div>
        <h1 class="pms-text-sm fw-bolder pms-text-slate-900 pms-tracking-tight m-0">
          Dynamic Banquet Menu — <span class="font-monospace pms-text-indigo-700">{{ $booking->booking_number }}</span>
        </h1>
        <p class="pms-text-11px pms-text-slate-500 fw-medium m-0">
          {{ $booking->hall->name ?? '-' }} • {{ $booking->guest_name }} ({{ $booking->guest_capacity }} Pax)
        </p>
      </div>
    </div>
    <a href="{{ route('banquet.hall-bookings.show', $booking->id) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 shadow-sm text-decoration-none">
      <i class="fa-solid fa-eye pms-text-indigo-600"></i> Back to Booking View
    </a>
  </div>

  <!-- 20% Categories | 40% Food Menu | 40% Selected Cart + Billing (Equal Height) -->
  <div class="d-flex flex-column flex-lg-row gap-3 align-items-stretch" style="min-height: calc(100vh - 210px);">

    <!-- 20% Left: Menu Categories Sidebar -->
    <div class="w-100 bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column" style="flex: 2 1 0%; min-width: 200px;">
      <div class="px-3 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80">
        <div class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">
          <i class="fa-solid fa-layer-group pms-text-indigo-600 me-1"></i> Categories
        </div>
      </div>
      <div class="p-2 d-flex flex-column gap-1 overflow-y-auto pms-flex-1">
        <button type="button" onclick="filterMenuCategory('', this)" class="bnq-cat-btn w-100 px-3 py-2 rounded-3 text-start pms-text-xs fw-bold border-0 pms-cursor-pointer d-flex justify-content-between align-items-center pms-bg-indigo-600 text-white">
          <span>All Menu Items</span>
          <span class="pms-text-10px opacity-75">{{ $posItems->count() }}</span>
        </button>
        @foreach($menuCategories as $cat)
          @php $catCnt = $posItems->where('category', $cat)->count(); @endphp
          <button type="button" data-cat="{{ $cat }}" onclick="filterMenuCategory(this.dataset.cat, this)" class="bnq-cat-btn w-100 px-3 py-2 rounded-3 text-start pms-text-xs fw-semibold border-0 pms-cursor-pointer d-flex justify-content-between align-items-center bg-white pms-text-slate-700 pms-hover-bg-slate-100">
            <span class="text-truncate">{{ $cat }}</span>
            <span class="pms-text-10px pms-text-slate-400">{{ $catCnt }}</span>
          </button>
        @endforeach
      </div>
    </div>

    <!-- 40% Center: Food Item Selection -->
    <div class="w-100 bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column" style="flex: 4 1 0%; min-width: 300px;">
      <div class="px-3 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between gap-2">
        <div class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">
          <i class="fa-solid fa-utensils pms-text-amber-600 me-1"></i> Food Items Menu
        </div>
        <button type="button" onclick="addCustomMenuItem()" class="pms-h-7 px-2.5 pms-text-11px fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200 rounded-2 pms-cursor-pointer">
          + Custom Item
        </button>
      </div>

      <div class="p-3 border-bottom pms-border-slate-100 pms-bg-slate-50-50">
        <div class="position-relative">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
          <input type="text" id="bnq-menu-search" oninput="filterMenuSearch(this.value)" placeholder="Search food item by name..." class="pms-h-9 pms-pl-8 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
        </div>
      </div>

      <div class="p-3 pms-flex-1 overflow-y-auto pms-bg-slate-50-50">
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-3 pms-gap-2-5" id="bnq-food-grid">
          @forelse($posItems as $item)
            @php
              $hasStockTrack = ($item->available_plates !== null) || $item->ingredients->isNotEmpty() || ($item->storeItem !== null);
              $availStock = (int) ($item->available_plates ?? 0);
              $isOut = $hasStockTrack && ($availStock <= 0 || $item->status === 'Out of Stock');
              $isLow = $hasStockTrack && !$isOut && $availStock <= 5;
              $itemPayload = [
                'id' => $item->id,
                'name' => $item->name,
                'price' => (float) $item->price,
                'available_plates' => $hasStockTrack ? $availStock : null,
                'has_stock_track' => $hasStockTrack,
                'status' => $item->status,
              ];
            @endphp
            <button type="button"
                    onclick='addFoodToCart(@json($itemPayload, JSON_HEX_APOS | JSON_HEX_QUOT))'
                    class="bnq-food-card text-start p-3 rounded-3 border {{ $isOut ? 'pms-border-rose-200 pms-bg-rose-50 opacity-75' : 'pms-border-slate-200-80 bg-white pms-hover-bg-indigo-50 pms-hover-border-indigo-300' }} pms-transition-all pms-cursor-pointer d-flex flex-column justify-content-between gap-2 shadow-sm"
                    data-cat="{{ strtolower($item->category ?? '') }}"
                    data-name="{{ strtolower($item->name) }}">
              <div class="d-flex align-items-start justify-content-between gap-1">
                <div class="pms-text-xs fw-bold pms-text-slate-900">{{ $item->emoji ? $item->emoji . ' ' : '' }}{{ $item->name }}</div>
                <span class="pms-w-6 pms-h-6 rounded-2 {{ $isOut ? 'pms-bg-rose-100 pms-text-rose-600' : 'pms-bg-indigo-50 pms-text-indigo-600' }} d-flex align-items-center justify-content-center flex-shrink-0 pms-text-10px">
                  <i class="fa-solid {{ $isOut ? 'fa-ban' : 'fa-plus' }}"></i>
                </span>
              </div>
              <div class="d-flex align-items-center justify-content-between gap-1">
                @if($hasStockTrack)
                  <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $isOut ? 'pms-bg-rose-100 pms-text-rose-700' : ($isLow ? 'pms-bg-amber-100 pms-text-amber-800' : 'pms-bg-emerald-50 pms-text-emerald-700') }}">
                    {{ $isOut ? 'Out of Stock' : ($isLow ? 'Low Stock: ' . $availStock : 'Stock: ' . $availStock) }}
                  </span>
                @else
                  <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-semibold pms-bg-slate-100 pms-text-slate-500">Unlimited</span>
                @endif
              </div>
              <div class="d-flex align-items-center justify-content-between pt-2 border-top pms-border-slate-100">
                <span class="pms-text-10px pms-text-slate-400 fw-semibold text-truncate">{{ $item->category ?? 'General' }}</span>
                <span class="font-monospace fw-bold pms-text-indigo-700 pms-text-xs">₹{{ number_format((float)$item->price, 2) }}</span>
              </div>
            </button>
          @empty
            <div class="pms-col-span-full py-5 text-center pms-text-xs pms-text-slate-400">
              No active POS menu items found. Use <strong>"+ Custom Item"</strong> above.
            </div>
          @endforelse
        </div>
      </div>
    </div>

    <!-- 40% Right: Selected Items Table (Editable Qty & Rate) + GST + Advance + Submit -->
    <div class="w-100 bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column" style="flex: 4 1 0%; min-width: 340px;">
      <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex align-items-center justify-content-between flex-shrink-0">
        <div>
          <div class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider">Selected Menu &amp; Billing</div>
          <div class="pms-text-10px pms-text-indigo-100">Editable Qty &amp; Rate • Dynamic Admin GST</div>
        </div>
        <span id="cart-count-badge" class="pms-px-2-5 pms-py-0-5 rounded-pill pms-bg-white-20 text-white pms-text-xs font-monospace fw-bold">0 Items</span>
      </div>

      <!-- Compact POS Cart Table -->
      <div class="pms-flex-1 overflow-y-auto p-3" id="bnq-cart-list">
        <div class="py-5 text-center pms-text-xs pms-text-slate-400 border border-dashed pms-border-slate-200 rounded-3">
          Click any food item from the center panel to add it here.
        </div>
      </div>

      <!-- Bottom Billing, GST, Advance & Submit -->
      <div class="p-3 border-top pms-border-slate-200 pms-bg-slate-50-70 d-flex flex-column gap-3 pms-text-xs flex-shrink-0">
        <!-- GST Mode Radio Tabs & Searchable GST Rate -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-2 align-items-end">
          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">GST Mode *</label>
            <div class="bs-grid pms-grid-cols-2 gap-1 p-1 bg-white rounded-3 border pms-border-slate-200">
              <label class="d-flex align-items-center justify-content-center py-2 px-2 rounded-2 pms-cursor-pointer m-0 fw-bold pms-text-10px menu-gst-tab pms-bg-indigo-600 text-white shadow-sm" data-mode="excluding" onclick="selectMenuGstMode('excluding')">
                <input type="radio" name="menu_gst_mode" value="excluding" checked class="d-none"> Excluding
              </label>
              <label class="d-flex align-items-center justify-content-center py-2 px-2 rounded-2 pms-cursor-pointer m-0 fw-bold pms-text-10px menu-gst-tab pms-text-slate-600" data-mode="including" onclick="selectMenuGstMode('including')">
                <input type="radio" name="menu_gst_mode" value="including" class="d-none"> Including
              </label>
            </div>
            <input type="hidden" id="menu-gst-mode" value="excluding">
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">GST Rate (Admin Master) *</label>
            <select id="menu-gst-pct" onchange="renderCart()" class="pms-h-9 px-2-5 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
              @foreach($gstOptions as $gp)
                <option value="{{ $gp }}" {{ (float)$gp === 5.0 ? 'selected' : '' }}>
                  {{ number_format((float)$gp, 0) }}% GST ({{ number_format((float)$gp / 2, 2) }}% + {{ number_format((float)$gp / 2, 2) }}%)
                </option>
              @endforeach
            </select>
          </div>
        </div>

        <!-- Totals with Split CGST & SGST -->
        <div class="bg-white border pms-border-slate-200-80 rounded-3 p-3 d-flex flex-column gap-2">
          <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Taxable Subtotal</span><strong id="m-sum-sub" class="font-monospace">₹ 0.00</strong></div>
          <div class="d-flex justify-content-between"><span id="m-lbl-cgst" class="pms-text-slate-500">CGST (2.50%)</span><strong id="m-sum-cgst" class="font-monospace">₹ 0.00</strong></div>
          <div class="d-flex justify-content-between"><span id="m-lbl-sgst" class="pms-text-slate-500">SGST (2.50%)</span><strong id="m-sum-sgst" class="font-monospace">₹ 0.00</strong></div>
          <div class="d-flex justify-content-between border-top pms-border-slate-200 pt-2 mt-1 pms-text-sm">
            <span class="fw-bold pms-text-slate-900">Menu Grand Total</span>
            <strong id="m-sum-total" class="font-monospace pms-text-indigo-700">₹ 0.00</strong>
          </div>
        </div>

        <!-- Optional Advance Payment -->
        <div class="bs-grid pms-grid-cols-3 gap-2">
          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-emerald-700 text-uppercase mb-1">Advance (₹)</label>
            <input type="number" id="m-adv-amt" min="0" step="0.01" value="0" class="pms-h-8-5 px-2 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Pay Mode</label>
            <select id="m-adv-mode" class="pms-h-8-5 px-2 pms-text-xs rounded-3 border pms-border-slate-200 bg-white w-100">
              @foreach($banquetPaymentModes as $pm)
                <option value="{{ $pm }}">{{ $pm }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Ref #</label>
            <input type="text" id="m-adv-ref" placeholder="Ref #" class="pms-h-8-5 px-2 pms-text-xs rounded-3 border pms-border-slate-200 bg-white w-100">
          </div>
        </div>

        <button type="button" onclick="submitMenuOrder()" class="w-100 pms-h-10 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
          <i class="fa-solid fa-check-circle me-1"></i> Save Menu Items &amp; Update Bill
        </button>
      </div>
    </div>

  </div>
</main>

@push('scripts')
<script>
  const MENU_STORE_URL = @json(route('banquet.hall-bookings.menu.store', $booking->id));
  const BOOKING_SHOW_URL = @json(route('banquet.hall-bookings.show', $booking->id));
  const MENU_CSRF = @json(csrf_token());

  let activeCatFilter = '';
  let activeSearchFilter = '';
  let cart = [];

  const mEsc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  const mInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function filterMenuCategory(cat, btn) {
    activeCatFilter = (cat || '').toLowerCase();
    document.querySelectorAll('.bnq-cat-btn').forEach(b => {
      b.classList.remove('pms-bg-indigo-600', 'text-white', 'fw-bold');
      b.classList.add('bg-white', 'pms-text-slate-700', 'fw-semibold');
    });
    if (btn) {
      btn.classList.remove('bg-white', 'pms-text-slate-700', 'fw-semibold');
      btn.classList.add('pms-bg-indigo-600', 'text-white', 'fw-bold');
    }
    applyFoodGridFilter();
  }

  function filterMenuSearch(q) {
    activeSearchFilter = (q || '').trim().toLowerCase();
    applyFoodGridFilter();
  }

  function applyFoodGridFilter() {
    document.querySelectorAll('.bnq-food-card').forEach(card => {
      const mCat = !activeCatFilter || (card.dataset.cat || '') === activeCatFilter;
      const mName = !activeSearchFilter || (card.dataset.name || '').includes(activeSearchFilter);
      card.classList.toggle('d-none', !(mCat && mName));
    });
  }

  function addFoodToCart(item) {
    const hasTrack = Boolean(item.has_stock_track);
    const maxStock = hasTrack ? Number(item.available_plates || 0) : null;
    if (hasTrack && (maxStock <= 0 || item.status === 'Out of Stock')) {
      Swal.fire('Out of Stock', `"${item.name}" is currently out of stock.`, 'warning');
      return;
    }
    const existing = cart.find(c => c.pos_item_id && Number(c.pos_item_id) === Number(item.id));
    if (existing) {
      if (hasTrack && existing.quantity + 1 > maxStock) {
        Swal.fire('Stock Limit Reached', `Only ${maxStock} plate(s) of "${item.name}" available in stock.`, 'warning');
        return;
      }
      existing.quantity += 1;
    } else {
      cart.push({
        pos_item_id: item.id,
        item_name: item.name,
        quantity: 1,
        unit_price: Number(item.price || 0),
        max_stock: maxStock,
      });
    }
    renderCart();
  }

  async function addCustomMenuItem() {
    const { value: formValues } = await Swal.fire({
      title: 'Add Custom Menu Item',
      html:
        '<input id="swal-c-name" class="swal2-input" placeholder="Item Name">' +
        '<input id="swal-c-qty" type="number" min="1" value="1" class="swal2-input" placeholder="Quantity">' +
        '<input id="swal-c-rate" type="number" min="0" step="0.01" value="0" class="swal2-input" placeholder="Unit Rate (₹)">',
      focusConfirm: false,
      showCancelButton: true,
      preConfirm: () => ({
        name: document.getElementById('swal-c-name').value.trim(),
        qty: Number(document.getElementById('swal-c-qty').value || 1),
        rate: Number(document.getElementById('swal-c-rate').value || 0),
      }),
    });
    if (formValues && formValues.name) {
      cart.push({
        pos_item_id: null,
        item_name: formValues.name,
        quantity: Math.max(1, formValues.qty),
        unit_price: Math.max(0, formValues.rate),
      });
      renderCart();
    }
  }

  function updateCartQty(idx, val) {
    if (!cart[idx]) return;
    let nextQty = Math.max(1, Math.floor(Number(val || 1)));
    const maxStock = cart[idx].max_stock;
    if (maxStock !== null && maxStock !== undefined && nextQty > Number(maxStock)) {
      Swal.fire('Stock Limit Reached', `Only ${maxStock} plate(s) of "${cart[idx].item_name}" available in stock.`, 'warning');
      nextQty = Math.max(1, Number(maxStock));
    }
    cart[idx].quantity = nextQty;
    renderCart();
  }

  function updateCartRate(idx, val) {
    if (!cart[idx]) return;
    cart[idx].unit_price = Math.max(0, Number(val || 0));
    renderCart();
  }

  function removeCartItem(idx) {
    cart.splice(idx, 1);
    renderCart();
  }

  function selectMenuGstMode(mode) {
    document.getElementById('menu-gst-mode').value = mode;
    document.querySelectorAll('.menu-gst-tab').forEach(el => {
      const sel = el.dataset.mode === mode;
      el.classList.toggle('pms-bg-indigo-600', sel);
      el.classList.toggle('text-white', sel);
      el.classList.toggle('shadow-sm', sel);
      el.classList.toggle('pms-text-slate-600', !sel);
    });
    renderCart();
  }

  function renderCart() {
    const listEl = document.getElementById('bnq-cart-list');
    document.getElementById('cart-count-badge').textContent = `${cart.length} Item(s)`;

    if (cart.length === 0) {
      listEl.innerHTML = '<div class="py-5 text-center pms-text-xs pms-text-slate-400 border border-dashed pms-border-slate-200 rounded-3">Click any food item from the center panel to add it here.</div>';
    } else {
      listEl.innerHTML = `
        <table class="bnq-pos-table pms-text-xs">
          <thead>
            <tr class="pms-text-10px fw-bold pms-text-slate-600 text-uppercase">
              <th class="py-2 px-2" style="width:28%;">Item</th>
              <th class="py-2 px-1 text-center" style="width:108px;">Qty</th>
              <th class="py-2 px-2 text-end" style="width:94px;">Rate (₹)</th>
              <th class="py-2 px-2 text-end text-nowrap" style="width:110px;">Total</th>
              <th class="py-2 px-1 text-center" style="width:34px;"></th>
            </tr>
          </thead>
          <tbody>
            ${cart.map((c, idx) => `
              <tr>
                <td class="py-2 px-2 fw-bold pms-text-slate-900" style="word-break:break-word;">
                  ${mEsc(c.item_name)}
                  ${(c.max_stock !== null && c.max_stock !== undefined) ? `<div class="pms-text-10px fw-semibold ${Number(c.max_stock) <= 5 ? 'pms-text-amber-700' : 'pms-text-emerald-700'}">Stock: ${c.max_stock}</div>` : ''}
                </td>
                <td class="py-2 px-1 text-center text-nowrap">
                  <div class="d-inline-flex align-items-center gap-1">
                    <button type="button" onclick="updateCartQty(${idx}, ${c.quantity - 1})" class="pms-w-6 pms-h-6 rounded-2 bg-white border pms-border-slate-300 fw-bold pms-cursor-pointer">-</button>
                    <input type="number" min="1" value="${c.quantity}" onchange="updateCartQty(${idx}, this.value)" class="pms-h-6 px-1 pms-text-xs font-monospace text-center rounded-2 border pms-border-slate-200 bg-white" style="width:42px;">
                    <button type="button" onclick="updateCartQty(${idx}, ${c.quantity + 1})" class="pms-w-6 pms-h-6 rounded-2 bg-white border pms-border-slate-300 fw-bold pms-cursor-pointer">+</button>
                  </div>
                </td>
                <td class="py-2 px-1">
                  <input type="number" min="0" step="0.01" value="${c.unit_price}" onchange="updateCartRate(${idx}, this.value)" class="pms-h-7 px-1-5 pms-text-xs font-monospace fw-bold text-end rounded-2 border pms-border-slate-200 bg-white w-100">
                </td>
                <td class="py-2 px-2 text-end font-monospace fw-bold pms-text-indigo-700 text-nowrap">${mInr(c.quantity * c.unit_price)}</td>
                <td class="py-2 px-1 text-center">
                  <button type="button" onclick="removeCartItem(${idx})" class="pms-w-6 pms-h-6 rounded-2 pms-bg-rose-50 pms-text-rose-600 border-0 pms-cursor-pointer"><i class="fa-solid fa-xmark pms-text-10px"></i></button>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      `;
    }

    const mode = document.getElementById('menu-gst-mode').value;
    const gstPct = Number(document.getElementById('menu-gst-pct').value || 0);
    const halfPct = (gstPct / 2).toFixed(2);
    const rawSum = cart.reduce((s, c) => s + (c.quantity * c.unit_price), 0);

    let sub = 0, gstAmt = 0, tot = 0;
    if (mode === 'including') {
      tot = rawSum;
      sub = gstPct > 0 ? (tot / (1 + gstPct / 100)) : tot;
      gstAmt = tot - sub;
    } else {
      sub = rawSum;
      gstAmt = sub * (gstPct / 100);
      tot = sub + gstAmt;
    }

    document.getElementById('m-lbl-cgst').textContent = `CGST (${halfPct}%)`;
    document.getElementById('m-lbl-sgst').textContent = `SGST (${halfPct}%)`;
    document.getElementById('m-sum-sub').textContent = mInr(sub);
    document.getElementById('m-sum-cgst').textContent = mInr(gstAmt / 2);
    document.getElementById('m-sum-sgst').textContent = mInr(gstAmt / 2);
    document.getElementById('m-sum-total').textContent = mInr(tot);
  }

  document.addEventListener('DOMContentLoaded', () => {
    renderCart();
    if (window.jQuery && $.fn.select2) {
      $('#menu-gst-pct').select2({ width: '100%', placeholder: 'Search GST rate...' }).on('change', renderCart);
    }
  });

  async function submitMenuOrder() {
    if (cart.length === 0) {
      Swal.fire('Info', 'Please select at least one food item first.', 'info');
      return;
    }
    const mode = document.getElementById('menu-gst-mode').value;
    const gstPct = Number(document.getElementById('menu-gst-pct').value || 0);
    const payload = {
      gst_mode: mode,
      advance_amount: Number(document.getElementById('m-adv-amt').value || 0),
      payment_mode: document.getElementById('m-adv-mode').value,
      payment_reference: document.getElementById('m-adv-ref').value.trim(),
      items: cart.map(c => ({
        pos_item_id: c.pos_item_id,
        item_name: c.item_name,
        quantity: c.quantity,
        unit_price: c.unit_price,
        gst_percentage: gstPct,
        gst_mode: mode,
      })),
    };

    try {
      const res = await fetch(MENU_STORE_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': MENU_CSRF },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        Swal.fire('Error', json.message || 'Failed to save menu items.', 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1200, showConfirmButton: false })
        .then(() => { window.location.href = BOOKING_SHOW_URL; });
    } catch (err) {
      Swal.fire('Error', 'Network error while saving menu items.', 'error');
    }
  }
</script>
@endpush
@endsection
