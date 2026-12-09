<script>
  /**
   * Shared Normal Black & White Tax Invoice Builder (Hotel Sagar Sonnet)
   * Modes:
   *  - 'combined' : All Bill (Room + Food + Extra Services) with separate Room/Food/Extra GST split (CGST = GST/2, SGST = GST/2)
   *  - 'room'     : Room Stay Separate Bill
   *  - 'food'     : Food & Restaurant Separate Bill
   *  - 'extra'    : Extra Services Separate Bill
   */
  window.attachFoodToRoomTariffFlag = window.attachFoodToRoomTariffFlag || false;
  window.buildSagarSonnetBillDocument = function (f, mode = 'combined', options = {}) {
    const esc = (str) => {
      if (str === null || str === undefined) return '';
      return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    };
    const r2 = (n) => Math.round(Number(n || 0));
    const r2Dec = (n) => Math.round(Number(n || 0) * 100) / 100;
    const fmt = (num) => r2(num).toLocaleString('en-IN');
    const fmtTax = (num) => {
      const v = r2Dec(num);
      return Number.isInteger(v)
        ? v.toLocaleString('en-IN')
        : v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    const numberToWordsINR = (num) => {
      const n = Math.round(Number(num || 0));
      if (n <= 0) return 'Rupees Zero Only';
      const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
      const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
      const two = (v) => v < 20 ? a[v] : b[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
      const three = (v) => (Math.floor(v / 100) ? a[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' ' : '') : '') + (v % 100 ? two(v % 100) : '');
      let rem = n, parts = [];
      const crore = Math.floor(rem / 10000000); rem %= 10000000;
      const lakh = Math.floor(rem / 100000); rem %= 100000;
      const thou = Math.floor(rem / 1000); rem %= 1000;
      if (crore) parts.push(three(crore) + ' Crore');
      if (lakh) parts.push(two(lakh) + ' Lakh');
      if (thou) parts.push(two(thou) + ' Thousand');
      if (rem) parts.push(three(rem));
      return 'Rupees ' + parts.join(' ').trim() + ' and Zero Paise Only';
    };

    const pg = f.primary_guest || {};
    const isArrivalBill = Boolean(options && options.arrivalBill);
    const balance = r2(f.balance || 0);
    const statusLower = (f.status || '').toLowerCase().trim();
    const isSettledStatus = ['settlement done', 'settled', 'checked out'].includes(statusLower);
    const isPreSettlement = statusLower ? !isSettledStatus : (balance > 0.01);
    const rawInvoiceNo = (f.split_invoices && f.split_invoices[mode])
      ? f.split_invoices[mode]
      : (f.invoice_number || f.latest_settlement_id || f.id);
    const invYear = new Date().getFullYear();
    const activeInvoiceNo = /^S-\d{4}-/.test(String(rawInvoiceNo || ''))
      ? String(rawInvoiceNo)
      : `S-${invYear}-${rawInvoiceNo}`;
    const settleNo = isArrivalBill ? '' : (f.settle_number || f.folio_number || '');

    const isExtraOrder = o => Boolean(
      o.is_extra_service ||
      o.order_type === 'extra_service' ||
      (o.items && o.items.some(it => it.hotel_service_id)) ||
      (o.served_by && o.served_by !== 'POS Cashier' && !o.table_number)
    );
    const activeOrders = (f.room_service_orders || []).filter(o => (o.order_status || '').toLowerCase() !== 'cancelled');
    const foodOrders = activeOrders.filter(o => !isExtraOrder(o));
    const extraOrders = activeOrders.filter(isExtraOrder);

    const roomNumbers = (f.rooms || []).map(r => r.room_number).filter(Boolean).join(', ') || '-';
    const companyName = pg.company_name || pg.company || f.company?.name || '';
    const companyGstin = pg.company_gst || f.company?.gstin || '';
    const invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const invDateTime = new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    const logoUrl = @json(asset('bill-logo.png'));
    const preparedBy = @json(auth()->user()->name ?? 'Front Desk');

    // Helper: compute dynamic taxable, tax, CGST (tax/2), SGST (tax/2) for a list of service/food orders
    const summarizeOrders = (ordersList) => {
      let rawSub = 0, disc = 0, uniDisc = 0, tax = 0, total = 0, qty = 0;
      ordersList.forEach(o => {
        const oSub = Number(o.subtotal || 0);
        const oDisc = Number(o.discount_amount || 0);
        const oUniDisc = Number(o.universal_discount_amount || 0);
        const oTax = Number(o.tax_amount || 0);
        const oTot = Number(o.total_amount || 0);
        rawSub += oSub > 0 ? oSub : Math.max(0, oTot + oUniDisc - oTax + oDisc);
        disc += oDisc;
        uniDisc += oUniDisc;
        tax += oTax;
        total += oTot;
        if (o.items && o.items.length > 0) {
          o.items.forEach(it => { qty += Number(it.quantity || 1); });
        } else {
          qty += 1;
        }
      });
      const sgst = r2Dec(tax / 2);
      const cgst = sgst;
      const taxable = Math.max(0, r2(total + uniDisc - tax));
      const fullPct = taxable > 0 ? r2((tax / taxable) * 100) : 0;
      const halfPct = r2(fullPct / 2).toFixed(2);
      return { rawSub: r2(rawSub), disc: r2(disc), uniDisc: r2(uniDisc), tax: r2(tax), sgst, cgst, taxable, total: r2(total), qty, halfPct };
    };

    const arrivalServices = Array.isArray(f.arraival_services) ? f.arraival_services : [];
    const arrivalServicesTotal = r2(arrivalServices.reduce((s, a) => s + Number(a.total_amount || 0), 0));

    const foodSum = summarizeOrders(foodOrders);
    const extraSum = summarizeOrders(extraOrders);
    const attachFoodToRoom = Boolean(
      options && options.attachFoodToRoomTariff !== undefined
        ? options.attachFoodToRoomTariff
        : (f && f.food_bill_attach_flag ? true : (f && f._attach_food_to_room_tariff !== undefined ? f._attach_food_to_room_tariff : window.attachFoodToRoomTariffFlag))
    );
    const attachServiceCharge = attachFoodToRoom
      ? r2(Number(options && options.food_bill_atatch_service_charge !== undefined ? options.food_bill_atatch_service_charge : (f.food_bill_atatch_service_charge || 0)))
      : 0;

    // =========================================================================
    // SEPARATE BILL LAYOUT (Food or Extra Services - matching Image 3)
    // =========================================================================
    if (mode === 'food' || mode === 'extra') {
      const targetOrders = mode === 'food' ? foodOrders : extraOrders;
      const targetSum = mode === 'food' ? foodSum : extraSum;
      const hsnCode = mode === 'food' ? '996331' : '999711';
      const billSubTitle = mode === 'food' ? 'FOOD & RESTAURANT BILL' : 'HOTEL EXTRA SERVICES BILL';

      let itemRows = '';
      let foodBillCount = 0;
      targetOrders.forEach(o => {
        if (mode === 'food') {
          foodBillCount++;
          const billNo = o.order_number || 'Food Bill';
          const oNetTaxable = Math.max(0, r2(Number(o.subtotal || 0) - Number(o.discount_amount || 0)))
            || Math.max(0, r2(Number(o.total_amount || 0) + Number(o.universal_discount_amount || 0) - Number(o.tax_amount || 0)));
          itemRows += `
            <tr>
              <td><strong>${esc(billNo)}</strong></td>
              <td class="num">${fmt(oNetTaxable)}</td>
            </tr>`;
        } else if (o.items && o.items.length > 0) {
          o.items.forEach(it => {
            const qty = Number(it.quantity || 1);
            const rate = Number(it.price || it.unit_price || 0);
            const lineAmt = Number(it.subtotal || (qty * rate));
            itemRows += `
              <tr>
                <td>${esc(it.item_name || it.name || 'Item')} <span style="font-size:9.5px;">(${esc(o.order_number || '')})</span></td>
                <td class="num">${qty}</td>
                <td class="num">${fmt(rate)}</td>
                <td class="num">${fmt(lineAmt)}</td>
              </tr>`;
          });
        } else {
          const lineAmt = Number(o.subtotal || o.total_amount || 0);
          itemRows += `
            <tr>
              <td>${esc(o.order_number || 'Order')} - ${esc(o.order_type || 'Service')}</td>
              <td class="num">1</td>
              <td class="num">${fmt(lineAmt)}</td>
              <td class="num">${fmt(lineAmt)}</td>
            </tr>`;
        }
      });

      if (!itemRows) {
        itemRows = `<tr><td colspan="${mode === 'food' ? 2 : 4}" style="text-align:center; padding:12px;">No ${mode === 'food' ? 'food / restaurant' : 'extra service'} charges recorded.</td></tr>`;
      }

      const cfd = f.corporate_food_discount || {};
      const corpFoodDisc = mode === 'food' ? r2(cfd.amount !== undefined ? cfd.amount : (f.total_food_discount || 0)) : 0;
      const foodAdvUsed = (mode === 'food' && f.food_advance && f.food_advance.has_food_advance) ? r2(f.food_advance.used_amount || 0) : 0;
      const paidDirect = mode === 'food' ? r2(f.food_paid_direct || 0) : r2(f.extra_paid_direct || 0);

      // Dynamic GST split (GST / 2 into SGST and CGST)
      const sepSgst = targetSum.sgst;
      const sepCgst = targetSum.cgst;
      const sepHalfPct = targetSum.halfPct;
      const sepUniDisc = mode === 'food' ? r2(targetSum.uniDisc || 0) : 0;
      const totalBeforeAdjust = r2(targetSum.taxable + targetSum.tax);
      const afterKnownDisc = Math.max(0, r2(totalBeforeAdjust - sepUniDisc - corpFoodDisc - foodAdvUsed - paidDirect));
      let attachDiscountAmt = 0;
      let folioSettledFoodAmt = 0;
      let finalPayable = 0;

      if (mode === 'food') {
        if (attachFoodToRoom) {
          attachDiscountAmt = afterKnownDisc;
          finalPayable = 0;
        } else {
          finalPayable = r2(f.food_balance !== undefined ? f.food_balance : Math.max(0, targetSum.total - corpFoodDisc - foodAdvUsed));
          if (finalPayable < afterKnownDisc) {
            folioSettledFoodAmt = Math.max(0, r2(afterKnownDisc - finalPayable));
          }
        }
      } else {
        finalPayable = r2(f.extra_services_balance !== undefined ? f.extra_services_balance : totalBeforeAdjust);
      }

      const renderSepCopy = (copyLabel) => `
        <div class="sep-wrap">
          <div class="sep-header">
            <div style="text-align:right; font-size:10px; font-weight:700; letter-spacing:0.5px; text-transform:uppercase;">${copyLabel}</div>
            <img src="${logoUrl}" alt="Hotel Logo" class="sep-logo">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div>A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
            <div>Purba Medinipur, West Bengal - 721602</div>
            <div>Phone: 9564900677 / 377 / 277</div>
            <div>www.hotelsagarsonnet.com</div>
            <div>hotelsagarsonnet777@gmail.com</div>
            <div style="margin-top:6px;">GST # 19AAHCN4907F1ZD</div>
            <div style="font-weight:700; margin-top:2px;">${isPreSettlement ? 'PROFORMA INVOICE (PI)' : 'TAX INVOICE'} (${billSubTitle})</div>
          </div>

          <div class="sep-rule"></div>

          <table class="sep-meta">
            ${!isPreSettlement ? `<tr><td class="lbl">Invoice No.</td><td>: <strong>${esc(activeInvoiceNo)}</strong></td></tr>` : ''}
            ${settleNo ? `<tr><td class="lbl">Settlement ID</td><td>: <strong>${esc(settleNo)}</strong></td></tr>` : ''}
            <tr><td class="lbl">Date</td><td>: ${invDateTime}</td></tr>
            <tr><td class="lbl">Guest</td><td>: ${esc(pg.name || 'In-House Guest')}</td></tr>
            <tr><td class="lbl">Room No</td><td>: ${esc(roomNumbers)}</td></tr>
            ${companyName ? `<tr><td class="lbl">Company Name</td><td>: ${esc(companyName)}</td></tr>` : ''}
            ${companyGstin ? `<tr><td class="lbl">GST #</td><td>: ${esc(companyGstin)}</td></tr>` : ''}
            <tr><td class="lbl">HSN/SAC Code</td><td>: ${hsnCode}</td></tr>
          </table>

          <table class="sep-items">
            <thead>
              ${mode === 'food'
                ? `<tr>
                    <th>Bill No. (RF / RMF)</th>
                    <th class="num" style="width:110px;">Amount</th>
                  </tr>`
                : `<tr>
                    <th>Item Name</th>
                    <th class="num" style="width:45px;">Qty</th>
                    <th class="num" style="width:75px;">Rate</th>
                    <th class="num" style="width:90px;">Amount</th>
                  </tr>`
              }
            </thead>
            <tbody>${itemRows}</tbody>
          </table>

          <table class="sep-totals">
            <tr>
              <td>${mode === 'food' ? 'Sub Total (Taxable)' : 'Sub Total (Taxable)'}</td>
              <td class="num" style="width:65px;">${mode === 'food' ? (foodBillCount + ' Bill(s)') : targetSum.qty}</td>
              <td class="num" style="width:90px;">${fmt(targetSum.taxable)}</td>
            </tr>
            ${mode !== 'food' && targetSum.disc > 0 ? `<tr><td>Less: Discount</td><td></td><td class="num">- ${fmt(targetSum.disc)}</td></tr>` : ''}
            <tr>
              <td>State GST (SGST) &nbsp;&nbsp; ${sepHalfPct}%</td>
              <td></td>
              <td class="num">${fmtTax(sepSgst)}</td>
            </tr>
            <tr>
              <td>Central GST (CGST) &nbsp; ${sepHalfPct}%</td>
              <td></td>
              <td class="num">${fmtTax(sepCgst)}</td>
            </tr>
            <tr>
              <td><strong>Bill Total (Incl. GST)</strong></td>
              <td></td>
              <td class="num"><strong>${fmt(totalBeforeAdjust)}</strong></td>
            </tr>
            ${sepUniDisc > 0 ? `<tr><td>Less: Special Discount</td><td></td><td class="num">- ${fmt(sepUniDisc)}</td></tr>` : ''}
            ${corpFoodDisc > 0 ? `<tr><td>Less: Overall Food Discount (${esc(cfd.label || (f.food_discount === 'amount' ? '₹' + fmt(corpFoodDisc) : (f.food_value ? f.food_value + '%' : '₹' + fmt(corpFoodDisc))))})</td><td></td><td class="num">- ${fmt(corpFoodDisc)}</td></tr>` : ''}
            ${foodAdvUsed > 0 ? `<tr><td>Less: Company Food Advance</td><td></td><td class="num">- ${fmt(foodAdvUsed)}</td></tr>` : ''}
            ${paidDirect > 0 ? `<tr><td>Less: Already Paid Direct</td><td></td><td class="num">- ${fmt(paidDirect)}</td></tr>` : ''}
            ${attachDiscountAmt > 0 ? `<tr><td>Discount</td><td></td><td class="num">- ${fmt(attachDiscountAmt)}</td></tr>` : ''}
            ${folioSettledFoodAmt > 0 ? `<tr><td>Less: Settled in Folio</td><td></td><td class="num">- ${fmt(folioSettledFoodAmt)}</td></tr>` : ''}
          </table>

          <div class="sep-grand">
            Total Amount : ₹ ${fmt(finalPayable)}
          </div>

          <div class="sep-footer">
            <div>Guest Name : ${esc(pg.name || 'In-House Guest')}</div>
            <div>Room Number : ${esc(roomNumbers)}</div>
            <div style="margin-top:16px;">Signature : _________________________________</div>
          </div>
        </div>
      `;

      const origCopyLabel = 'ORIGINAL';
      const dupCopyLabel = 'DUPLICATE';
      const html = renderSepCopy(origCopyLabel) + '<div class="page-break"></div>' + renderSepCopy(dupCopyLabel);

      const styles = `
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page { size: A4 portrait; margin: 0; }
        body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 11.5px; line-height: 1.45; margin: 0; }
        .page-break { page-break-before: always; break-before: page; height: 0; }
        .sep-wrap { width: 100%; max-width: 780px; margin: 0 auto; padding: 12mm 14mm; color: #000; }
        .sep-header { text-align: center; font-size: 11px; line-height: 1.4; margin-bottom: 8px; }
        .sep-logo { width: 54px; height: 54px; object-fit: contain; display: block; margin: 0 auto 4px; }
        .sep-header .h-name { font-size: 15px; font-weight: 700; letter-spacing: 0.4px; }
        .sep-rule { border-top: 1px dashed #000; margin: 8px 0; }
        .sep-meta { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 10px; }
        .sep-meta td { padding: 1.5px 0; vertical-align: top; }
        .sep-meta td.lbl { width: 130px; font-weight: 600; }
        .sep-items { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 8px; }
        .sep-items th { border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 5px 4px; text-align: left; font-weight: 700; }
        .sep-items td { padding: 4px; vertical-align: top; }
        .sep-items th.num, .sep-items td.num, .sep-totals td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .sep-totals { width: 100%; border-collapse: collapse; border-top: 1px dashed #000; font-size: 11px; }
        .sep-totals td { padding: 3px 4px; }
        .sep-grand { text-align: right; font-size: 13px; font-weight: 700; margin: 10px 0 18px; padding-top: 6px; border-top: 1px dashed #000; }
        .sep-footer { font-size: 11px; line-height: 1.7; margin-top: 10px; }
      `;
      return { html, styles };
    }

    // =========================================================================
    // COMBINED / ROOM A4 TAX INVOICE (matching Image 1 - Black & White + Logo)
    // =========================================================================
    const nights = Number(f.total_nights || 1);
    const grossRoom = r2(f.room_total_amount !== undefined ? f.room_total_amount : (f.total_amount || 0));
    const discAmt = r2(f.discount_amount || 0);
    const discPct = Number(f.discount_percentage || 0);
    const roomGstAmt = r2(f.gst_amount || 0);
    const roomGstPct = Number(f.gst_percentage || 0);
    const roomPayable = r2(f.room_payable_amount !== undefined ? f.room_payable_amount : (f.payable_amount || 0));
    const roomTaxable = Math.max(0, r2(roomPayable - roomGstAmt));
    const roomSgst = r2Dec(roomGstAmt / 2);
    const roomCgst = roomSgst;
    const roomHalfPct = roomGstPct > 0 ? (roomGstPct / 2).toFixed(2) : '0.00';

    const advancePaid = r2(f.advance_amount || 0);
    const totalPaid = r2(f.total_paid || 0);

    const cfd = f.corporate_food_discount || {};
    const allFoodDiscount = r2(cfd.amount !== undefined ? cfd.amount : (f.total_food_discount || 0));
    const foodAdvUsed = (f.food_advance && f.food_advance.has_food_advance) ? r2(f.food_advance.used_amount || 0) : 0;
    const foodAdvUnused = (f.food_advance && f.food_advance.has_food_advance) ? r2(f.food_advance.unused_advance || 0) : 0;

    // Frontend-only merged food values when Attach Food Bill to Room Tariff flag = 1
    const folioFoodOrders = foodOrders.filter(o => !['paid via cash', 'paid via upi/card', 'paid'].includes((o.payment_status || '').toLowerCase()));
    const mergedFoodSum = summarizeOrders(folioFoodOrders);
    const mergedFoodPayable = attachFoodToRoom
      ? r2(f.food_balance !== undefined ? f.food_balance : Math.max(0, mergedFoodSum.total - allFoodDiscount - foodAdvUsed))
      : 0;
    const mergedFoodTax = attachFoodToRoom ? Math.min(mergedFoodPayable, mergedFoodSum.tax) : 0;
    const mergedFoodTaxable = attachFoodToRoom ? Math.max(0, r2(mergedFoodPayable - mergedFoodTax)) : 0;

    // Build itemized ledger rows (Date | Description | HSN/SAC | Charge | Credit)
    let ledgerRows = '';
    const checkinDateShort = f.checkin_date_fmt || invDate;

    const tariffSegments = Array.isArray(f.tariff_segments) ? f.tariff_segments : [];
    if (!isArrivalBill && tariffSegments.length > 0 && (f.rooms || []).length <= 1) {
      const attachExtra = attachFoodToRoom
        ? ((Number(f.after_attach_amount || 0) > 0)
            ? Math.max(0, r2(Number(f.after_attach_amount) - grossRoom) + attachServiceCharge)
            : r2(mergedFoodPayable + attachServiceCharge))
        : 0;
      tariffSegments.forEach((seg, sIdx) => {
        const segNights = Number(seg.nights || 1);
        let segAmt = r2(seg.amount || (Number(seg.rate || 0) * segNights));
        if (attachFoodToRoom && sIdx === tariffSegments.length - 1) {
          segAmt = r2(segAmt + attachExtra);
        }
        ledgerRows += `
          <tr>
            <td>${esc(seg.date_fmt || checkinDateShort)}</td>
            <td>Room Tariff${segNights > 1 ? ` (${segNights} Nights)` : ''}</td>
            <td class="num">996311</td>
            <td class="num">${fmt(segAmt)}</td>
            <td class="num">0</td>
          </tr>`;
      });
    } else {
      (f.rooms || []).forEach((r, idx) => {
        const rate = Number(r.rate || 0);
        let roomTot = (f.rooms.length === 1 && Number(f.room_total_amount || 0) > 0) ? r2(f.room_total_amount) : r2(rate * nights);
        if (attachFoodToRoom && idx === 0) {
          if (Number(f.after_attach_amount || 0) > 0 && f.rooms.length === 1) {
            roomTot = r2(Number(f.after_attach_amount) + attachServiceCharge);
          } else {
            roomTot = r2(roomTot + mergedFoodPayable + attachServiceCharge);
          }
        }
        ledgerRows += `
          <tr>
            <td>${esc(checkinDateShort)}</td>
            <td>Room Tariff${nights > 1 ? ` (${nights} Nights)` : ''}</td>
            ${!isArrivalBill ? '<td class="num">996311</td>' : ''}
            <td class="num">${fmt(roomTot)}</td>
            <td class="num">0</td>
          </tr>`;
      });
    }

    if (mode === 'combined' || isArrivalBill) {
      arrivalServices.forEach(as => {
        const q = Number(as.quantity || 1);
        const p = Number(as.price || 0);
        const tot = Number(as.total_amount || (q * p));
        const qtyLabel = q > 1 ? ` (${q} x ₹${fmt(p)})` : '';
        ledgerRows += `
          <tr>
            <td>${esc(checkinDateShort)}</td>
            <td>Extra Service: ${esc(as.service_name || 'Service')}${qtyLabel}</td>
            ${!isArrivalBill ? '<td class="num">999711</td>' : ''}
            <td class="num">${fmt(tot)}</td>
            <td class="num">0</td>
          </tr>`;
      });
    }

    if (mode === 'combined') {
      activeOrders.forEach(o => {
        const isEx = isExtraOrder(o);
        // When Attach Food Bill to Room Tariff flag = 1, hide KOTs & KOT prices completely
        if (!isEx && attachFoodToRoom) return;
        const hsn = isEx ? '999711' : '996331';
        const dt = o.created_at_fmt || o.date_short || checkinDateShort;
        if (!isEx) {
          const billLabel = o.order_number || 'Food Bill';
          const isRmf = String(billLabel).toUpperCase().includes('RMF') || String(o.order_type || '').toLowerCase() === 'room dining';
          const descText = (isRmf && !String(billLabel).toLowerCase().includes('room service'))
            ? `${billLabel} (Room Service)`
            : billLabel;
          const oNetTaxable = Math.max(0, r2(Number(o.subtotal || 0) - Number(o.discount_amount || 0)))
            || Math.max(0, r2(Number(o.total_amount || 0) + Number(o.universal_discount_amount || 0) - Number(o.tax_amount || 0)));
          ledgerRows += `
            <tr>
              <td>${esc(dt)}</td>
              <td>${esc(descText)}</td>
              <td class="num">${hsn}</td>
              <td class="num">${fmt(oNetTaxable)}</td>
              <td class="num">0</td>
            </tr>`;
        } else {
          const subExclTax = Math.max(0, r2(Number(o.total_amount || 0) - Number(o.tax_amount || 0)));
          const svcNames = (o.items || []).map(it => it.item_name || it.name).filter(Boolean).join(', ');
          const svcLabel = svcNames || o.items_summary || 'Service';
          ledgerRows += `
            <tr>
              <td>${esc(dt)}</td>
              <td>Extra Service (${esc(svcLabel)})</td>
              <td class="num">${hsn}</td>
              <td class="num">${fmt(subExclTax)}</td>
              <td class="num">0</td>
            </tr>`;
        }
      });
    }

    if (discAmt > 0) {
      const roomDiscLbl = discPct > 0 ? `${discPct}%` : `₹${fmt(discAmt)}`;
      ledgerRows += `
        <tr>
          <td>${esc(invDate)}</td>
          <td>Special Room Discount (${roomDiscLbl})</td>
          ${!isArrivalBill ? '<td class="num">-</td>' : ''}
          <td class="num">0</td>
          <td class="num">${fmt(discAmt)}</td>
        </tr>`;
    }
    const overallFoodDiscLbl = cfd.label || (f.food_discount === 'amount' ? `₹${fmt(allFoodDiscount)}` : (f.food_value ? `${f.food_value}%` : `₹${fmt(allFoodDiscount)}`));
    if (mode === 'combined' && !attachFoodToRoom && allFoodDiscount > 0) {
      ledgerRows += `
        <tr>
          <td>${esc(invDate)}</td>
          <td>Overall Food Discount (${esc(overallFoodDiscLbl)})</td>
          <td class="num">-</td>
          <td class="num">0</td>
          <td class="num">${fmt(allFoodDiscount)}</td>
        </tr>`;
    }
    if (mode === 'combined' && !attachFoodToRoom && foodAdvUsed > 0) {
      ledgerRows += `
        <tr>
          <td>${esc(invDate)}</td>
          <td>Company Food Advance Covered</td>
          <td class="num">-</td>
          <td class="num">0.00</td>
          <td class="num">${fmt(foodAdvUsed)}</td>
        </tr>`;
    }
    if (mode === 'combined' && !attachFoodToRoom && foodAdvUnused > 0) {
      ledgerRows += `
        <tr>
          <td>${esc(invDate)}</td>
          <td>Unused Food Advance Credit</td>
          <td class="num">-</td>
          <td class="num">0.00</td>
          <td class="num">${fmt(foodAdvUnused)}</td>
        </tr>`;
    }

    if (isArrivalBill) {
      const advList = Array.isArray(f.advance_payments) ? f.advance_payments : [];
      if (advList.length > 0) {
        advList.forEach((p, idx) => {
          const pDate = p.date || invDate;
          const pMode = p.payment_mode || 'Cash';
          const pRem = p.remarks && p.remarks !== 'Advance deposit from Arrivals' ? ` (${p.remarks})` : '';
          ledgerRows += `
            <tr>
              <td>${esc(pDate)}</td>
              <td>Advance Part Payment #${idx + 1} — ${esc(pMode)}${esc(pRem)}</td>
              <td class="num">0</td>
              <td class="num">${fmt(p.amount)}</td>
            </tr>`;
        });
      } else if (advancePaid > 0) {
        ledgerRows += `
          <tr>
            <td>${esc(invDate)}</td>
            <td>Advance Payment Received</td>
            <td class="num">0</td>
            <td class="num">${fmt(advancePaid)}</td>
          </tr>`;
      }
    }

    // Separate Tax Summary rows: Room GST != Food GST != Extra Services GST, each split equally (/2) into SGST & CGST
    const effRoomTaxable = attachFoodToRoom ? r2(roomTaxable + mergedFoodTaxable + attachServiceCharge) : roomTaxable;
    const effRoomGst = attachFoodToRoom ? r2(roomGstAmt + mergedFoodTax) : roomGstAmt;
    const effRoomSgst = r2Dec(effRoomGst / 2);
    const effRoomCgst = effRoomSgst;
    const effRoomHalfPct = attachFoodToRoom
      ? (effRoomTaxable > 0 ? ((effRoomGst / effRoomTaxable) * 100 / 2).toFixed(2) : roomHalfPct)
      : roomHalfPct;

    const taxSlabs = [];
    if (effRoomTaxable > 0 || effRoomGst > 0) {
      taxSlabs.push({
        label: 'Room',
        sgstPct: effRoomHalfPct,
        cgstPct: effRoomHalfPct,
        taxable: effRoomTaxable,
        sgst: effRoomSgst,
        cgst: effRoomCgst,
        tax: effRoomGst
      });
    }
    if (mode === 'combined' && !attachFoodToRoom && (foodSum.taxable > 0 || foodSum.tax > 0)) {
      taxSlabs.push({
        label: 'Food',
        sgstPct: foodSum.halfPct,
        cgstPct: foodSum.halfPct,
        taxable: foodSum.taxable,
        sgst: foodSum.sgst,
        cgst: foodSum.cgst,
        tax: foodSum.tax
      });
    }
    if (mode === 'combined' && (extraSum.taxable > 0 || extraSum.tax > 0)) {
      taxSlabs.push({
        label: 'Extra',
        sgstPct: extraSum.halfPct,
        cgstPct: extraSum.halfPct,
        taxable: extraSum.taxable,
        sgst: extraSum.sgst,
        cgst: extraSum.cgst,
        tax: extraSum.tax
      });
    }

    let taxRowsHtml = '';
    taxSlabs.forEach(t => {
      taxRowsHtml += `
        <tr>
          <td>${t.label}</td>
          <td>${t.sgstPct}%</td>
          <td>${t.cgstPct}%</td>
          <td class="num">${fmt(t.taxable)}</td>
          <td class="num">${fmt(t.tax)}</td>
        </tr>`;
    });

    const totalTaxableSum = r2(taxSlabs.reduce((s, t) => s + t.taxable, 0));
    const totalSgstSum = r2Dec(taxSlabs.reduce((s, t) => s + t.sgst, 0));
    const totalCgstSum = totalSgstSum;

    let gstSummaryRowsHtml = '';
    if (taxSlabs.length === 1) {
      gstSummaryRowsHtml = `
        <tr><td>SGST ${taxSlabs[0].sgstPct}%</td><td class="num">${fmtTax(totalSgstSum)}</td></tr>
        <tr><td>CGST ${taxSlabs[0].cgstPct}%</td><td class="num">${fmtTax(totalCgstSum)}</td></tr>
      `;
    } else if (taxSlabs.length > 1) {
      taxSlabs.forEach(t => {
        const inclTag = t.label === 'Food' ? ' (Incl.)' : '';
        gstSummaryRowsHtml += `
          <tr><td>${t.label} SGST ${t.sgstPct}%${inclTag}</td><td class="num">${fmtTax(t.sgst)}</td></tr>
          <tr><td>${t.label} CGST ${t.cgstPct}%${inclTag}</td><td class="num">${fmtTax(t.cgst)}</td></tr>
        `;
      });
    } else {
      gstSummaryRowsHtml = `
        <tr><td>SGST 0%</td><td class="num">0</td></tr>
        <tr><td>CGST 0%</td><td class="num">0</td></tr>
      `;
    }

    const invoiceTotal = isArrivalBill
      ? Math.max(0, r2(grossRoom - discAmt + arrivalServicesTotal))
      : (mode === 'room'
          ? (attachFoodToRoom ? r2(roomPayable + mergedFoodPayable + attachServiceCharge) : roomPayable)
          : r2((f.effective_payable !== undefined ? f.effective_payable : (roomPayable + Number(f.total_room_service_charges || 0))) + attachServiceCharge));
    const displayPaid = isArrivalBill
      ? advancePaid
      : (mode === 'room' ? Math.min(totalPaid, invoiceTotal) : totalPaid);
    const displayBalance = isArrivalBill
      ? Math.max(0, r2(invoiceTotal - displayPaid))
      : (mode === 'room'
          ? (attachFoodToRoom
              ? Math.max(0, r2(invoiceTotal - displayPaid))
              : r2(f.room_balance !== undefined ? f.room_balance : Math.max(0, invoiceTotal - advancePaid)))
          : r2(balance + attachServiceCharge));

    let settlementText = 'Direct Payment';
    if (isArrivalBill && Array.isArray(f.advance_payments) && f.advance_payments.length > 0) {
      settlementText = f.advance_payments.map((p, idx) =>
        `#${idx + 1} (${esc(p.date || invDate)}): ${esc(p.payment_mode || 'Cash')} — ₹ ${fmt(p.amount)}`
      ).join('<br>');
    } else if (f.settlements_history && f.settlements_history.length > 0) {
      settlementText = f.settlements_history.map(s => {
        const dtStr = (s.date && s.date !== 'N/A') ? ` (${esc(s.date)})` : '';
        return `${esc(s.payment_mode || 'Cash')} ${fmt(s.amount || s.paid_amount)}${dtStr}`;
      }).join('<br>');
    } else if (advancePaid > 0) {
      if (Array.isArray(f.advance_payments) && f.advance_payments.length > 0) {
        settlementText = f.advance_payments.map(p =>
          `${esc(p.payment_mode || 'Advance')} ${fmt(p.amount)}${p.date && p.date !== 'N/A' ? ` (${esc(p.date)})` : ''}`
        ).join('<br>');
      } else {
        settlementText = `Advance Paid ${fmt(advancePaid)}`;
      }
    }

    const invoiceTitle = isPreSettlement ? 'PROFORMA INVOICE (PI)' : 'TAX INVOICE';
    const origTag = 'ORIGINAL';
    const dupTag = 'DUPLICATE';

    const renderA4Copy = (recipientTag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box">
            <img src="${logoUrl}" alt="Hotel Sagar Sonnet Logo">
          </div>
          <div class="a4-hotel-info">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
            <div>Purba Medinipur, West Bengal - 721602</div>
            <div>Phone : 9564900677 / 377 / 277</div>
            <div>www.hotelsagarsonnet.com</div>
            <div>Email : hotelsagarsonnet777@gmail.com</div>
          </div>
          <div class="a4-logo-spacer"></div>
        </div>

        <div class="a4-title-bar">
          <div>GST # 19AAHCN4907F1ZD</div>
          <div class="t-center">${invoiceTitle}</div>
          <div class="t-right">${recipientTag}</div>
        </div>

        <div class="a4-meta-box">
          <table class="a4-meta-left">
            <tr><td class="lbl">Guest Name</td><td>: <strong>${esc(pg.name || 'In-House Guest')}</strong></td></tr>
            <tr><td class="lbl">Company Name</td><td>: <strong>${esc(companyName || '-')}</strong></td></tr>
            <tr><td class="lbl">Address</td><td>: ${esc(pg.address || '-')}</td></tr>
            <tr><td class="lbl">Phone</td><td>: ${esc(pg.mobile || '-')}</td></tr>
            <tr><td class="lbl">GST #</td><td>: ${esc(companyGstin || '-')}</td></tr>
            <tr><td class="lbl">Place of supply</td><td>: WEST BENGAL - 19</td></tr>
            <tr><td class="lbl">${isArrivalBill ? 'Expected Check In' : 'Check In'}</td><td>: ${esc(f.checkin_date_fmt || '')} ${esc(f.checkin_time_fmt || '')}</td></tr>
            <tr><td class="lbl">${isArrivalBill ? 'Expected Check Out' : 'Check Out'}</td><td>: ${esc(f.checkout_date_fmt || '')} ${esc(f.checkout_time_fmt || '')}</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Room No</td><td>: <strong>${esc(roomNumbers)}</strong></td></tr>
            ${!isPreSettlement ? `<tr><td class="lbl">Invoice No.</td><td>: <strong>${esc(activeInvoiceNo)}</strong></td></tr>` : ''}
            ${settleNo ? `<tr><td class="lbl">Settlement ID</td><td>: <strong>${esc(settleNo)}</strong></td></tr>` : ''}
            <tr><td class="lbl">${isArrivalBill ? 'Booking ID' : 'Check-in ID'}</td><td>: ${esc(f.reserve_id || ('RES-' + f.id))}</td></tr>
            <tr><td class="lbl">Date</td><td>: ${invDate}</td></tr>
            <tr><td class="lbl">Pax</td><td>: ${esc(String(f.total_guests_count || 1))}</td></tr>
            <tr><td class="lbl">No. of Day(s)</td><td>: ${nights}</td></tr>
            <tr><td class="lbl">Pay Inst.</td><td>: ${esc(f.reservation_mode || 'Direct Payment')}</td></tr>
          </table>
        </div>

        <div class="a4-ledger-box">
          <table class="a4-ledger">
            <thead>
              <tr>
                <th style="width:95px;">Date</th>
                <th>Description</th>
                ${!isArrivalBill ? '<th class="num" style="width:75px;">HSN/SAC</th>' : ''}
                <th class="num" style="width:95px;">Charge</th>
                <th class="num" style="width:85px;">Credit</th>
              </tr>
            </thead>
            <tbody>
              ${ledgerRows}
            </tbody>
          </table>
        </div>

        <div class="a4-summary-box">
          <div class="a4-sum-left">
            ${!isArrivalBill ? `
              <table class="a4-tax-tbl">
                <tr>
                  <th>Type</th>
                  <th>SGST%</th>
                  <th>CGST%</th>
                  <th class="num">Amount</th>
                  <th class="num">Tax Amt.</th>
                </tr>
                ${taxRowsHtml}
              </table>
            ` : ''}
            <div class="a4-settle">
              <strong>Settlement Details:</strong><br>
              ${settlementText}
            </div>
          </div>
          <div class="a4-sum-right">
            <table class="a4-tot-tbl">
              ${isArrivalBill ? `
                <tr><td>Room Tariff</td><td class="num">${fmt(grossRoom)}</td></tr>
                ${arrivalServicesTotal > 0 ? `<tr><td>Extra Services</td><td class="num">${fmt(arrivalServicesTotal)}</td></tr>` : ''}
                ${discAmt > 0 ? `<tr><td>Less: Discount</td><td class="num">- ${fmt(discAmt)}</td></tr>` : ''}
                <tr class="bold-row"><td>Total Amount</td><td class="num">${fmt(invoiceTotal)}</td></tr>
                ${(Array.isArray(f.advance_payments) && f.advance_payments.length > 0)
                  ? f.advance_payments.map((p, idx) => `<tr><td>Advance #${idx + 1} (${esc(p.date || invDate)})</td><td class="num">- ${fmt(p.amount)}</td></tr>`).join('')
                  : `<tr><td>Less Advance Paid</td><td class="num">${fmt(displayPaid)}</td></tr>`}
                <tr class="bold-row"><td>Balance</td><td class="num">${fmt(displayBalance)}</td></tr>
              ` : `
                <tr><td>Taxable Amount</td><td class="num">${fmt(totalTaxableSum)}</td></tr>
                ${gstSummaryRowsHtml}
                ${mode === 'combined' && !attachFoodToRoom && foodSum.uniDisc > 0 ? `<tr><td>Less: Food Special Discount</td><td class="num">- ${fmt(foodSum.uniDisc)}</td></tr>` : ''}
                ${mode === 'combined' && !attachFoodToRoom && (allFoodDiscount + foodAdvUsed + foodAdvUnused) > 0 ? `<tr><td>Less Overall Food Disc.${allFoodDiscount > 0 ? ' (' + esc(overallFoodDiscLbl) + ')' : ''}</td><td class="num">- ${fmt(allFoodDiscount + foodAdvUsed + foodAdvUnused)}</td></tr>` : ''}
                ${Number(f.universal_discount_amount || 0) > 0 ? `<tr><td>Less: Universal Discount${f.universal_discount_type === 'amount' ? '' : (Number(f.universal_discount_value || 0) > 0 ? ' (' + Number(f.universal_discount_value) + '%)' : '')}</td><td class="num">- ${fmt(f.universal_discount_amount)}</td></tr>` : ''}
                <tr class="bold-row"><td>${isPreSettlement ? 'Proforma Total' : 'Invoice Amount'}</td><td class="num">${fmt(invoiceTotal)}</td></tr>
              `}
            </table>
          </div>
        </div>

        <div class="a4-words">
          <strong>Amount in Words :</strong> ${numberToWordsINR(invoiceTotal)}
        </div>

        <div class="a4-decl">
          <div>Prepared By: ${esc(preparedBy)}</div>
          <div style="font-size:9px; margin-top:3px; line-height:1.35;">
            ${isPreSettlement
              ? 'PROFORMA INVOICE (PI): This is a pre-settlement estimate statement provided for guest review prior to final settlement. No final tax invoice number is assigned until settlement is completed.'
              : 'I AGREE THAT I AM RESPONSIBLE FOR THE FULL PAYMENT OF THIS INVOICE, IN THE EVENT IT IS NOT PAID BY THE COMPANY, ORGANISATION OR PERSON INDICATED ABOVE.'}
          </div>
        </div>

        <div class="a4-sign-row">
          <div>GUEST SIGNATURE</div>
          <div style="font-weight:700; font-size:12px;">Thank you for staying with us.</div>
          <div>CASHIER / FO SIGNATURE</div>
        </div>
      </div>
    `;

    const html = isArrivalBill
      ? renderA4Copy('')
      : (renderA4Copy(origTag) + '<div class="page-break"></div>' + renderA4Copy(dupTag));

    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 11px; line-height: 1.4; margin: 0; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
      .a4-wrap { width: 100%; max-width: 794px; margin: 0 auto; padding: 10mm 12mm; color: #000; }
      .a4-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 6px; }
      .a4-logo-box { width: 85px; flex-shrink: 0; }
      .a4-logo-box img { width: 76px; height: 76px; object-fit: contain; display: block; }
      .a4-logo-spacer { width: 85px; flex-shrink: 0; }
      .a4-hotel-info { flex: 1; text-align: center; font-size: 10.5px; line-height: 1.35; }
      .a4-hotel-info .h-name { font-size: 15px; font-weight: 700; letter-spacing: 0.4px; }
      .a4-hotel-info .h-unit { font-weight: 700; }
      .a4-title-bar { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; font-size: 10.5px; font-weight: 700; }
      .a4-title-bar .t-center { font-size: 12px; text-align: center; }
      .a4-title-bar .t-right { text-align: right; }
      .a4-meta-box { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; }
      .a4-meta-left { width: 49%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-right { width: 49%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-left td, .a4-meta-right td { padding: 1.5px 2px; vertical-align: top; }
      .a4-meta-left td.lbl { width: 105px; white-space: nowrap; }
      .a4-meta-right td.lbl { width: 100px; white-space: nowrap; }
      .a4-ledger-box { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; min-height: 210px; }
      .a4-ledger { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-ledger th { border-bottom: 1px solid #000; padding: 4px 6px; text-align: left; font-weight: 700; }
      .a4-ledger td { padding: 3.5px 6px; vertical-align: top; }
      .a4-ledger th.num, .a4-ledger td.num, .num { text-align: right; font-variant-numeric: tabular-nums; }
      .a4-summary-box { display: flex; justify-content: space-between; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; gap: 16px; }
      .a4-sum-left { width: 54%; display: flex; flex-direction: column; justify-content: space-between; }
      .a4-sum-right { width: 44%; }
      .a4-tax-tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px; }
      .a4-tax-tbl th, .a4-tax-tbl td { padding: 2px 4px; text-align: left; }
      .a4-tax-tbl th.num, .a4-tax-tbl td.num { text-align: right; }
      .a4-settle { font-size: 10.5px; line-height: 1.4; }
      .a4-tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-tot-tbl td { padding: 2px 4px; }
      .a4-tot-tbl tr.bold-row td { font-weight: 700; }
      .a4-words { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 8px; font-size: 10.5px; }
      .a4-decl { padding: 6px 4px; font-size: 10px; }
      .a4-sign-row { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 28px; padding: 0 4px; font-size: 10px; font-weight: 700; }
    `;

    return { html, styles };
  };

  /**
   * Partial / Advance Payment Receipt Builder (Normal Black & White + Logo)
   */
  window.buildPartialPaymentReceiptDocument = function (f, payment) {
    const esc = (str) => {
      if (str === null || str === undefined) return '';
      return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    };
    const r0 = (n) => Math.round(Number(n || 0));
    const fmt = (num) => r0(num).toLocaleString('en-IN');
    const numberToWordsINR = (num) => {
      const n = r0(num);
      if (n <= 0) return 'Rupees Zero Only';
      const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
      const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
      const two = (v) => v < 20 ? a[v] : b[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
      const three = (v) => (Math.floor(v / 100) ? a[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' ' : '') : '') + (v % 100 ? two(v % 100) : '');
      let rem = n, parts = [];
      const crore = Math.floor(rem / 10000000); rem %= 10000000;
      const lakh = Math.floor(rem / 100000); rem %= 100000;
      const thou = Math.floor(rem / 1000); rem %= 1000;
      if (crore) parts.push(three(crore) + ' Crore');
      if (lakh) parts.push(two(lakh) + ' Lakh');
      if (thou) parts.push(two(thou) + ' Thousand');
      if (rem) parts.push(three(rem));
      return 'Rupees ' + parts.join(' ').trim() + ' Only';
    };

    const pg = f.primary_guest || {};
    const roomNumbers = (f.rooms || []).map(r => r.room_number).filter(Boolean).join(', ') || '-';
    const logoUrl = @json(asset('bill-logo.png'));
    const preparedBy = @json(auth()->user()->name ?? 'Front Desk');
    const paidAmt = r0(payment.paid_amount ?? payment.amount ?? 0);
    const totalBill = r0(f.effective_payable !== undefined ? f.effective_payable : (f.payable_amount || 0));
    const remBal = r0(f.balance || 0);

    const html = `
      <div class="rcp-wrap">
        <div class="rcp-head">
          <img src="${logoUrl}" alt="Logo" class="rcp-logo">
          <div class="rcp-title-blk">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div style="font-weight:700;">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia, Purba Medinipur - 721602</div>
            <div>Phone : 9564900677 / 377 / 277 &bull; GST # 19AAHCN4907F1ZD</div>
          </div>
          <div style="width:64px;"></div>
        </div>

        <div class="rcp-bar">
          <span>PAYMENT RECEIPT</span>
          <span>${esc(payment.settlement_number || 'RECEIPT')}</span>
        </div>

        <table class="rcp-meta">
          <tr>
            <td class="lbl">Guest Name</td><td>: <strong>${esc(pg.name || 'Guest')}</strong></td>
            <td class="lbl">Receipt Date</td><td>: ${esc(payment.date || '')} ${esc(payment.time || '')}</td>
          </tr>
          <tr>
            <td class="lbl">Room No</td><td>: <strong>${esc(roomNumbers)}</strong></td>
            <td class="lbl">Folio / Ref #</td><td>: ${esc(f.folio_number || f.reserve_id || '')}</td>
          </tr>
          <tr>
            <td class="lbl">Payment Mode</td><td>: <strong>${esc(payment.payment_mode || 'Cash')}</strong></td>
            <td class="lbl">Txn / Ref</td><td>: ${esc(payment.txn_id || '-')}</td>
          </tr>
        </table>

        <table class="rcp-tbl">
          <thead>
            <tr>
              <th>Description</th>
              <th class="num" style="width:140px;">Amount (₹)</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Part / Settlement Payment Received (${esc(payment.payment_mode || 'Cash')})${payment.remarks ? ' - ' + esc(payment.remarks) : ''}</td>
              <td class="num"><strong>₹ ${fmt(paidAmt)}</strong></td>
            </tr>
          </tbody>
        </table>

        <div class="rcp-sum">
          <div><strong>Amount in Words:</strong> ${numberToWordsINR(paidAmt)}</div>
          <div style="text-align:right;">
            <div>Total Folio Bill: <strong>₹ ${fmt(totalBill)}</strong></div>
            <div>Current Balance Due: <strong>₹ ${fmt(remBal)}</strong></div>
          </div>
        </div>

        <div class="rcp-sign">
          <div>Prepared By: ${esc(preparedBy)}</div>
          <div>GUEST SIGNATURE</div>
          <div>CASHIER / FO SIGNATURE</div>
        </div>
      </div>
    `;

    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 11px; line-height: 1.45; padding: 12mm 14mm; margin: 0; }
      .rcp-wrap { width: 100%; max-width: 740px; margin: 0 auto; border: 1px solid #000; padding: 14px; }
      .rcp-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
      .rcp-logo { width: 64px; height: 64px; object-fit: contain; }
      .rcp-title-blk { flex: 1; text-align: center; font-size: 10px; }
      .rcp-title-blk .h-name { font-size: 15px; font-weight: 700; }
      .rcp-bar { display: flex; justify-content: space-between; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 6px; font-weight: 700; font-size: 11.5px; margin-bottom: 10px; }
      .rcp-meta { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 12px; }
      .rcp-meta td { padding: 2px 4px; }
      .rcp-meta td.lbl { width: 95px; font-weight: 700; }
      .rcp-tbl { width: 100%; border-collapse: collapse; font-size: 11px; margin-bottom: 10px; }
      .rcp-tbl th, .rcp-tbl td { border: 1px solid #000; padding: 6px 8px; text-align: left; }
      .rcp-tbl th.num, .rcp-tbl td.num { text-align: right; font-variant-numeric: tabular-nums; }
      .rcp-sum { display: flex; justify-content: space-between; gap: 12px; font-size: 10.5px; padding: 6px 0; border-bottom: 1px dashed #000; margin-bottom: 24px; }
      .rcp-sign { display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; padding-top: 12px; }
    `;
    return { html, styles };
  };

  /**
   * Shared modal to attach/detach Food Bill into Room Tariff with optional service charge (persisted to DB)
   */
  window.openAttachFoodBillModal = async function (f, onSaved) {
    if (!f || !f.id) return;
    const isCurrentlyOn = Boolean(f.food_bill_attach_flag);
    const roomTariff = Math.round(Number(f.room_total_amount || f.total_amount || 0));
    const corpDisc = Number((f.corporate_food_discount && f.corporate_food_discount.amount !== undefined) ? f.corporate_food_discount.amount : (f.total_food_discount || 0));
    const rawFood = Number(f.raw_food_balance || 0) > 0 ? Number(f.raw_food_balance) : Number(f.total_food_amount || 0);
    const netFood = Math.max(0, Math.round(rawFood - corpDisc));
    const afterAttachPreview = Number(f.after_attach_amount || 0) > 0 ? Math.round(Number(f.after_attach_amount)) : Math.round(roomTariff + netFood);
    const currentCharge = Number(f.food_bill_atatch_service_charge || 0);

    const fmtRs = (v) => '₹ ' + Math.round(Number(v || 0)).toLocaleString('en-IN');

    const res = await Swal.fire({
      title: isCurrentlyOn ? 'Food Bill Attached to Room Tariff' : 'Attach Food Bill to Room Tariff?',
      html: `
        <div style="text-align:left; font-size:12.5px; color:#334155;">
          <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
              <span>Room Tariff:</span><strong>${fmtRs(roomTariff)}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
              <span>Food Bill:</span><strong>${fmtRs(netFood)}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; padding-top:6px; border-top:1px dashed #cbd5e1; color:#0f172a;">
              <span style="font-weight:700;">After Attach Amount:</span><strong>${fmtRs(afterAttachPreview)}</strong>
            </div>
          </div>
          <label for="swal-food-attach-service-charge" style="display:block; font-size:11px; font-weight:700; text-transform:uppercase; color:#475569; margin-bottom:5px;">
            Service Charge for Attach Operation (Optional ₹)
          </label>
          <input id="swal-food-attach-service-charge" type="number" min="0" step="1" value="${currentCharge > 0 ? currentCharge : ''}" placeholder="0 (Optional)"
                 style="width:100%; height:38px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; font-weight:700;">
          <p style="font-size:11px; color:#64748b; margin-top:6px;">
            Flag = 1 hole Combined/Room Bill-e Food Bill alada dekhabena; Room Tariff-e (After Attach Amount + Service Charge) dekhabe.
          </p>
        </div>
      `,
      icon: 'question',
      showCancelButton: true,
      showDenyButton: isCurrentlyOn,
      confirmButtonText: isCurrentlyOn ? 'Save / Keep Attached' : 'Yes, Attach Food Bill',
      denyButtonText: 'Detach Food Bill',
      cancelButtonText: 'Cancel',
      confirmButtonColor: '#d97706',
      denyButtonColor: '#dc2626',
      heightAuto: false,
      preConfirm: () => {
        const val = parseFloat(document.getElementById('swal-food-attach-service-charge')?.value || '0');
        return isNaN(val) || val < 0 ? 0 : val;
      }
    });

    if (res.isDismissed) return;

    const attachFlag = res.isDenied ? 0 : 1;
    const svcCharge = res.isDenied ? 0 : (res.value || 0);
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    try {
      const apiRes = await fetch(`{{ url('front-office/folio') }}/${f.id}/attach-food-bill`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          attach: attachFlag,
          food_bill_atatch_service_charge: svcCharge,
        }),
      });
      const data = await apiRes.json();
      if (!apiRes.ok || !data.success) {
        throw new Error(data.message || 'Failed to update attach status.');
      }
      f.food_bill_attach_flag = Boolean(data.food_bill_attach_flag);
      f.food_bill_atatch_service_charge = Number(data.food_bill_atatch_service_charge || 0);
      f.after_attach_amount = Number(data.after_attach_amount || 0);
      window.attachFoodToRoomTariffFlag = f.food_bill_attach_flag;

      if (typeof onSaved === 'function') {
        onSaved(data);
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Network error', heightAuto: false });
    }
  };
</script>
