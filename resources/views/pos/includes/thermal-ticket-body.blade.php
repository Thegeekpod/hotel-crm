<div id="printable-kot-area" class="space-y-4">

  <!-- 1. ORIGINAL COPY (FOR GUEST / TAX INVOICE) -->
  <div id="kot-ticket-guest" class="kot-ticket-slip bg-white p-4 border border-dashed border-black font-sans text-xs text-black">
    <div class="text-center leading-tight">
      <h3 class="text-center font-bold text-sm tracking-wide uppercase m-0">HOTEL SAGAR SONNET</h3>
      <div class="text-[11px] font-semibold">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
      <div class="text-[10.5px]">H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
      <div class="text-[10.5px]">Purba Medinipur, West Bengal - 721602</div>
      <div class="text-[10.5px]">hotelsagarsonnet777@gmail.com</div>
      <div class="text-[11px] font-bold uppercase mt-1">RESTAURANT</div>
      <div class="text-[10.5px]">GST NO. 19AAHCN4907F1ZD</div>
      <div class="text-[10.5px]">Phone - 9564900677 / 377 / 277</div>
    </div>

    <div class="divider-line border-b border-dashed border-black my-2"></div>

    <div class="text-[11px] space-y-0.5">
      <div class="flex justify-between">
        <span id="kot-guest-order-num"><strong>Bill No. : --</strong></span>
        <span id="kot-guest-time">Date: --</span>
      </div>
      <div><strong>Table \ Room :</strong> <span id="kot-guest-dest">--</span></div>
      <div id="row-kot-guest-kots" style="display:none;"><strong>KOTs :</strong> <span id="kot-guest-kots-list" class="font-mono font-bold">--</span></div>
      <div><strong>Guest Name :</strong> <span id="kot-guest-name">Guest</span></div>
      <div id="row-kot-guest-privilege" style="display:none;"><strong>Privilege Card :</strong> <span id="kot-guest-privilege" class="font-mono font-bold">--</span></div>
      <div id="row-kot-guest-company" style="display:none;"><strong>Company :</strong> <span id="kot-guest-company" class="font-bold">--</span></div>
      <div id="row-kot-guest-gstin" style="display:none;"><strong>GSTIN :</strong> <span id="kot-guest-gstin" class="font-mono">--</span></div>
      <div><strong>Pay Mode :</strong> <span id="kot-guest-billing">--</span></div>
      <div><strong>User :</strong> {{ auth()->user()->name ?? 'Cashier' }}</div>
    </div>

    <div class="text-center font-bold text-xs mt-2 mb-1" id="kot-guest-badge-header">Tax Invoice</div>

    <div class="divider-line border-b border-dashed border-black my-1"></div>

    <div id="kot-guest-primary-table-wrap">
      <table class="w-full border-collapse text-left text-[11px]">
        <thead>
          <tr class="border-b border-dashed border-black">
            <th class="py-1 font-bold" id="kot-guest-col-1">Item(s)</th>
            <th class="text-center w-16 py-1 font-bold" id="kot-guest-col-2">Qty</th>
            <th class="text-right w-20 py-1 font-bold" id="kot-guest-amount-header">Amount</th>
          </tr>
        </thead>
        <tbody id="kot-guest-items-table">
          <!-- Dynamic Guest Items -->
        </tbody>
      </table>
    </div>

    <div id="kot-guest-food-items-section" class="hidden">
      <table class="w-full border-collapse text-left text-[10.5px]">
        <thead>
          <tr class="border-b border-dashed border-black">
            <th class="py-1 font-bold">Item</th>
            <th class="text-center w-10 py-1 font-bold">Qty</th>
            <th class="text-right w-14 py-1 font-bold">Rate</th>
            <th class="text-right w-16 py-1 font-bold">Amt</th>
          </tr>
        </thead>
        <tbody id="kot-guest-food-items-tbody">
          <!-- Consolidated Food Items -->
        </tbody>
      </table>
    </div>

    <div class="divider-line border-b border-dashed border-black my-2" id="divider-kot-guest-tax"></div>

    <div id="kot-guest-tax-breakdown" class="space-y-0.5 text-[11px]">
      <div class="flex justify-between">
        <span>Sub Total</span>
        <span class="font-mono">₹ <span id="kot-guest-subtotal">0.00</span></span>
      </div>
      <div class="flex justify-between" id="row-kot-guest-discount" style="display: none;">
        <span>Discount (<span id="kot-guest-discount-rate">0%</span>)</span>
        <span class="font-mono">- ₹ <span id="kot-guest-discount-amount">0.00</span></span>
      </div>
      <div class="flex justify-between" id="row-kot-guest-cgst">
        <span>Central GST (<span id="kot-guest-cgst-rate">2.50</span>%)</span>
        <span class="font-mono">₹ <span id="kot-guest-cgst-amount">0.00</span></span>
      </div>
      <div class="flex justify-between" id="row-kot-guest-sgst">
        <span>State GST (<span id="kot-guest-sgst-rate">2.50</span>%)</span>
        <span class="font-mono">₹ <span id="kot-guest-sgst-amount">0.00</span></span>
      </div>
      <div class="flex justify-between" id="row-kot-guest-universal-discount" style="display: none;">
        <span>Special Discount (<span id="kot-guest-universal-discount-rate">0%</span>)</span>
        <span class="font-mono">- ₹ <span id="kot-guest-universal-discount-amount">0.00</span></span>
      </div>
    </div>

    <div class="divider-line border-b border-dashed border-black my-2" id="divider-kot-guest-total"></div>

    <div class="flex justify-between font-bold text-xs" id="row-kot-guest-totals">
      <span><span id="kot-guest-total-label">Total Qty</span>: <span id="kot-guest-total-qty">0</span></span>
      <span id="wrap-kot-guest-grand-total">Total Amount : ₹ <span id="kot-guest-grand-total">0</span></span>
    </div>

    <div id="kot-guest-unsettled-note" class="text-center font-bold text-[10px] border border-dashed border-black p-1 mt-2" style="display:none;">
      *** KITCHEN ORDER TICKET (KOT) &bull; RATES SHOWN ON FINAL BILL ***
    </div>

    <div class="divider-line border-b border-dashed border-black my-2"></div>
    <div id="kot-guest-notes-line" class="text-[10px]">
      Instructions: None
    </div>
    <div class="divider-line border-b border-dashed border-black my-2"></div>

    <div class="text-[10.5px] space-y-1 mt-2">
      <div>Signature : ________________________</div>
      <div class="text-center font-bold pt-2">THANK YOU VISIT AGAIN</div>
    </div>
  </div>

  <!-- Perforation / Tear Strip -->
  <div id="kot-tear-strip" class="kot-tear-strip text-center py-2 text-[10px] text-black font-mono select-none">
    - - - - - - - - - - - - - - - - - - - - - - - - - - -<br>
    ✂ TEAR / CUT HERE (KITCHEN COPY BELOW) ✂<br>
    - - - - - - - - - - - - - - - - - - - - - - - - - - -
  </div>

  <!-- 2. DUPLICATE COPY (FOR KITCHEN - KOT) -->
  <div id="kot-ticket-kitchen" class="kot-ticket-slip bg-white p-4 border border-dashed border-black font-mono text-xs text-black">
    <div class="text-center leading-tight">
      <h3 class="text-center font-bold text-sm tracking-wide uppercase m-0">HOTEL SAGAR SONNET</h3>
      <div class="text-[11px] font-bold mt-0.5" id="kot-kitchen-badge-header">KITCHEN ORDER TICKET (KOT)</div>
      <div class="text-[10px]">*** DUPLICATE KITCHEN COPY ***</div>
    </div>

    <div class="divider-line border-b border-dashed border-black my-2"></div>

    <div class="text-[11px] space-y-0.5">
      <div class="flex justify-between">
        <span id="kot-kitchen-order-num"><strong>KOT: --</strong></span>
        <span id="kot-kitchen-time">Time: --:--</span>
      </div>
      <div><strong>Table \ Room :</strong> <span id="kot-kitchen-dest" class="font-bold">--</span></div>
      <div><strong>Guest :</strong> <span id="kot-kitchen-name">--</span></div>
      <div><strong>Mode :</strong> <span id="kot-kitchen-billing">--</span></div>
    </div>

    <div class="divider-line border-b border-dashed border-black my-2"></div>

    <table class="w-full border-collapse text-left text-[11px]">
      <thead>
        <tr class="border-b border-dashed border-black">
          <th class="py-1 font-bold">Kitchen Item</th>
          <th class="text-center w-14 py-1 font-bold">Qty</th>
        </tr>
      </thead>
      <tbody id="kot-kitchen-items-table">
        <!-- Dynamic Kitchen Items -->
      </tbody>
    </table>

    <div class="divider-line border-b border-dashed border-black my-2"></div>

    <div class="flex justify-between font-bold text-xs">
      <span>Total Qty:</span>
      <span id="kot-kitchen-total-qty">0</span>
    </div>

    <div class="divider-line border-b border-dashed border-black my-2"></div>

    <div id="kot-kitchen-notes-line" class="text-[10.5px] font-bold border border-dashed border-black p-1.5">
      Kitchen Instructions: None
    </div>

    <div class="divider-line border-b border-dashed border-black my-2"></div>
    <div class="text-center text-[10px]">Kitchen Order Routing | DUPLICATE KITCHEN COPY</div>
  </div>

</div>
