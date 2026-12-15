<script>
  /**
   * Shared Banquet Bill & Advance Receipt Print Builder
   * Mirrors the exact Hotel Sagar Sonnet Guest Settlement print designs:
   *  - 'menu'    : Separate Food Bill (.sep-wrap) with ORIGINAL + DUPLICATE
   *  - 'hall'    : A4 Tax Invoice / Proforma for Hall Charges (.a4-wrap) with ORIGINAL + DUPLICATE
   *  - 'overall' : A4 Combined Tax Invoice / Proforma (Hall + Menu) (.a4-wrap) with ORIGINAL + DUPLICATE
   *  - Payment / Advance Receipt (.rcp-wrap) with ORIGINAL + DUPLICATE
   */
  window.buildBanquetBillDocument = function (b, mode = 'overall') {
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
      const bW = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
      const two = (v) => v < 20 ? a[v] : bW[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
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

    const logoUrl = @json(asset('bill-logo.png'));
    const preparedBy = @json(auth()->user()->name ?? 'Banquet Desk');
    const menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const payments = Array.isArray(b.payments) ? b.payments : [];
    const isSettled = String(b.status || '').toLowerCase() === 'checked out' || Boolean(b.invoice_number);
    const showTaxInvoice = isSettled;
    const invNo = b.invoice_number || b.booking_number || '';
    const bDate = b.booking_date ? String(b.booking_date).slice(0, 10) : '-';
    const invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const invDateTime = new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    const hallName = b.hall?.name || 'Banquet Hall';

    // =========================================================================
    // 1. FOOD / MENU SEPARATE BILL (Exact Guest Settlement .sep-wrap design)
    // =========================================================================
    if (mode === 'menu') {
      let itemRows = '';
      let menuTaxable = 0, menuGst = 0, menuTotal = 0, totalQty = 0;

      menuItems.forEach(m => {
        const q = Number(m.quantity || 1);
        const rate = Number(m.unit_price || 0);
        const sub = Number(m.subtotal || (q * rate));
        const gst = Number(m.gst_amount || 0);
        const tot = Number(m.total_amount || (sub + gst));
        menuTaxable += sub;
        menuGst += gst;
        menuTotal += tot;
        totalQty += q;
        itemRows += `
          <tr>
            <td>${esc(m.item_name || 'Item')}</td>
            <td class="num">${q}</td>
            <td class="num">${fmt(rate)}</td>
            <td class="num">${fmt(sub)}</td>
          </tr>`;
      });

      if (!itemRows) {
        itemRows = '<tr><td colspan="4" style="text-align:center; padding:12px;">No banquet food / menu items recorded.</td></tr>';
      }

      const sepTaxable = r2(menuTaxable);
      const sepGst = r2Dec(menuGst);
      const sepSgst = r2Dec(sepGst / 2);
      const sepCgst = sepSgst;
      const sepTotal = r2(menuTotal);
      const effPct = sepTaxable > 0 ? ((sepGst / sepTaxable) * 100) : 0;
      const sepHalfPct = (effPct / 2).toFixed(2);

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
            <div style="font-weight:700; margin-top:2px;">${showTaxInvoice ? 'TAX INVOICE' : 'PROFORMA INVOICE (PI)'} (BANQUET FOOD &amp; MENU BILL)</div>
          </div>

          <div class="sep-rule"></div>

          <table class="sep-meta">
            ${showTaxInvoice ? `<tr><td class="lbl">Invoice No.</td><td>: <strong>${esc(invNo)}</strong></td></tr>` : ''}
            <tr><td class="lbl">Booking No.</td><td>: <strong>${esc(b.booking_number || '-')}</strong></td></tr>
            <tr><td class="lbl">Date</td><td>: ${esc(invDateTime)}</td></tr>
            <tr><td class="lbl">Guest</td><td>: ${esc(b.guest_name || 'Guest')}</td></tr>
            <tr><td class="lbl">Banquet Hall</td><td>: ${esc(hallName)}</td></tr>
            ${b.company_name ? `<tr><td class="lbl">Company Name</td><td>: ${esc(b.company_name)}</td></tr>` : ''}
            ${b.gst_number ? `<tr><td class="lbl">GST #</td><td>: ${esc(b.gst_number)}</td></tr>` : ''}
            <tr><td class="lbl">HSN/SAC Code</td><td>: 996331</td></tr>
          </table>

          <table class="sep-items">
            <thead>
              <tr>
                <th>Item Name</th>
                <th class="num" style="width:45px;">Qty</th>
                <th class="num" style="width:75px;">Rate</th>
                <th class="num" style="width:90px;">Amount</th>
              </tr>
            </thead>
            <tbody>${itemRows}</tbody>
          </table>

          <table class="sep-totals">
            <tr>
              <td>Sub Total (Taxable)</td>
              <td class="num" style="width:65px;">${totalQty}</td>
              <td class="num" style="width:90px;">${fmt(sepTaxable)}</td>
            </tr>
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
              <td class="num"><strong>${fmt(sepTotal)}</strong></td>
            </tr>
          </table>

          <div class="sep-grand">
            Total Amount : ₹ ${fmt(sepTotal)}
          </div>

          <div class="sep-footer">
            <div>Guest Name : ${esc(b.guest_name || 'Guest')}</div>
            <div>Banquet Hall : ${esc(hallName)}</div>
            <div style="margin-top:16px;">Signature : _________________________________</div>
          </div>
        </div>
      `;

      const html = renderSepCopy('ORIGINAL') + '<div class="page-break"></div>' + renderSepCopy('DUPLICATE');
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
      return { html, styles, title: 'Banquet Food Bill - ' + invNo };
    }

    // =========================================================================
    // 2. HALL / OVERALL (COMBINE) A4 TAX INVOICE (Exact Guest Settlement .a4-wrap)
    // =========================================================================
    const hallSub = r2(b.hall_subtotal || 0);
    const hallGst = r2Dec(b.hall_gst_amount || 0);
    const hallTot = r2(b.hall_total || 0);
    const hallGstPct = Number(b.gst_percentage || 0);

    const menuSub = r2(menuItems.reduce((s, m) => s + Number(m.subtotal || 0), 0));
    const menuGst = r2Dec(menuItems.reduce((s, m) => s + Number(m.gst_amount || 0), 0));
    const menuTot = r2(menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0));

    let ledgerRows = '';
    const taxSlabs = [];

    if (mode === 'hall' || mode === 'overall') {
      ledgerRows += `
        <tr>
          <td>${esc(bDate)}</td>
          <td>Banquet Hall Rental: ${esc(hallName)} (${esc(b.guest_capacity || 0)} Pax, ${esc(b.duration_hours || 0)} hrs)</td>
          <td class="num">996339</td>
          <td class="num">${fmt(hallSub)}</td>
          <td class="num">0</td>
        </tr>`;
      const halfH = (hallGstPct / 2).toFixed(2);
      taxSlabs.push({ label: 'Hall', sgstPct: halfH, cgstPct: halfH, taxable: hallSub, tax: hallGst, sgst: r2Dec(hallGst / 2), cgst: r2Dec(hallGst / 2) });
    }

    if (mode === 'overall' && menuItems.length > 0) {
      menuItems.forEach(m => {
        const q = Number(m.quantity || 1);
        const rate = Number(m.unit_price || 0);
        const sub = r2(m.subtotal || (q * rate));
        ledgerRows += `
          <tr>
            <td>${esc(bDate)}</td>
            <td>${esc(m.item_name || 'Menu Item')} (${q} x ₹${fmt(rate)})</td>
            <td class="num">996331</td>
            <td class="num">${fmt(sub)}</td>
            <td class="num">0</td>
          </tr>`;
      });
      const effMenuPct = menuSub > 0 ? ((menuGst / menuSub) * 100) : 0;
      const halfM = (effMenuPct / 2).toFixed(2);
      taxSlabs.push({ label: 'Food', sgstPct: halfM, cgstPct: halfM, taxable: menuSub, tax: menuGst, sgst: r2Dec(menuGst / 2), cgst: r2Dec(menuGst / 2) });
    }

    const totalTaxableSum = r2(taxSlabs.reduce((s, t) => s + t.taxable, 0));
    const totalSgstSum = r2Dec(taxSlabs.reduce((s, t) => s + t.sgst, 0));
    const totalCgstSum = totalSgstSum;
    const discountAmt = mode === 'overall' ? r2(b.discount_amount || 0) : 0;
    const discLabel = (b.discount_type === 'percentage' && Number(b.discount_value || 0) > 0)
      ? ` (${Number(b.discount_value)}%)`
      : '';
    const invoiceTotal = mode === 'hall' ? hallTot : Math.max(0, r2(hallTot + menuTot - discountAmt));
    const totalPaid = r2(b.paid_amount || 0);
    const balanceDue = mode === 'overall' ? Math.max(0, r2(invoiceTotal - totalPaid)) : invoiceTotal;

    let taxRowsHtml = '';
    taxSlabs.forEach(t => {
      taxRowsHtml += `
        <tr>
          <td>${esc(t.label)}</td>
          <td>${t.sgstPct}%</td>
          <td>${t.cgstPct}%</td>
          <td class="num">${fmt(t.taxable)}</td>
          <td class="num">${fmtTax(t.tax)}</td>
        </tr>`;
    });

    let gstSummaryRowsHtml = '';
    if (taxSlabs.length === 1) {
      gstSummaryRowsHtml = `
        <tr><td>SGST ${taxSlabs[0].sgstPct}%</td><td class="num">${fmtTax(totalSgstSum)}</td></tr>
        <tr><td>CGST ${taxSlabs[0].cgstPct}%</td><td class="num">${fmtTax(totalCgstSum)}</td></tr>`;
    } else if (taxSlabs.length > 1) {
      taxSlabs.forEach(t => {
        gstSummaryRowsHtml += `
          <tr><td>${t.label} SGST ${t.sgstPct}%</td><td class="num">${fmtTax(t.sgst)}</td></tr>
          <tr><td>${t.label} CGST ${t.cgstPct}%</td><td class="num">${fmtTax(t.cgst)}</td></tr>`;
      });
    } else {
      gstSummaryRowsHtml = '<tr><td>SGST 0%</td><td class="num">0</td></tr><tr><td>CGST 0%</td><td class="num">0</td></tr>';
    }

    let settlementText = '';
    if (payments.length > 0) {
      settlementText = payments.map(p => {
        const dt = p.paid_at ? new Date(p.paid_at).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : bDate;
        return `${esc(p.payment_mode || 'Cash')} ${fmt(p.amount)} (${esc(p.payment_type || 'Advance')}, ${esc(dt)})`;
      }).join('<br>');
    } else if (totalPaid > 0) {
      settlementText = `${esc(b.payment_mode || 'Advance')} ${fmt(totalPaid)}`;
    }

    const invoiceTitle = showTaxInvoice
      ? (mode === 'hall' ? 'TAX INVOICE (BANQUET HALL)' : 'TAX INVOICE')
      : (mode === 'hall' ? 'PROFORMA INVOICE (BANQUET HALL)' : 'PROFORMA INVOICE (PI)');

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
            <tr><td class="lbl">Guest Name</td><td>: <strong>${esc(b.guest_name || 'Guest')}</strong></td></tr>
            <tr><td class="lbl">Company Name</td><td>: <strong>${esc(b.company_name || '-')}</strong></td></tr>
            <tr><td class="lbl">Address</td><td>: ${esc(b.guest_address || '-')}</td></tr>
            <tr><td class="lbl">Phone</td><td>: ${esc(b.guest_phone || '-')}</td></tr>
            <tr><td class="lbl">GST #</td><td>: ${esc(b.gst_number || '-')}</td></tr>
            <tr><td class="lbl">Place of supply</td><td>: WEST BENGAL - 19</td></tr>
            <tr><td class="lbl">Event Type</td><td>: ${esc(b.event_type || 'Banquet Event')}</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Banquet Hall</td><td>: <strong>${esc(hallName)}</strong></td></tr>
            ${showTaxInvoice ? `<tr><td class="lbl">Invoice No.</td><td>: <strong>${esc(invNo)}</strong></td></tr>` : ''}
            <tr><td class="lbl">Booking ID</td><td>: <strong>${esc(b.booking_number || '-')}</strong></td></tr>
            <tr><td class="lbl">Event Date</td><td>: ${esc(bDate)}</td></tr>
            <tr><td class="lbl">Time &amp; Hrs</td><td>: ${esc(b.start_time || '-')} (${esc(b.duration_hours || 0)}h)</td></tr>
            <tr><td class="lbl">Pax</td><td>: ${esc(String(b.guest_capacity || 0))}</td></tr>
            <tr><td class="lbl">Bill Date</td><td>: ${esc(invDate)}</td></tr>
          </table>
        </div>

        <div class="a4-ledger-box">
          <table class="a4-ledger">
            <thead>
              <tr>
                <th style="width:95px;">Date</th>
                <th>Description</th>
                <th class="num" style="width:75px;">HSN/SAC</th>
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
            ${settlementText ? `<div class="a4-settle">
              <strong>Settlement Details:</strong><br>
              ${settlementText}
            </div>` : ''}
          </div>
          <div class="a4-sum-right">
            <table class="a4-tot-tbl">
              <tr><td>Taxable Amount</td><td class="num">${fmt(totalTaxableSum)}</td></tr>
              ${gstSummaryRowsHtml}
              ${discountAmt > 0 ? `<tr><td>Less: Overall Discount${esc(discLabel)}</td><td class="num">- ${fmt(discountAmt)}</td></tr>` : ''}
              <tr class="bold-row"><td>${showTaxInvoice ? 'Invoice Amount' : 'Proforma Total'}</td><td class="num">${fmt(invoiceTotal)}</td></tr>
              ${mode === 'overall' ? `
                <tr><td>Less: Paid / Advance</td><td class="num">- ${fmt(totalPaid)}</td></tr>
                <tr class="bold-row"><td>Balance Due</td><td class="num">${fmt(balanceDue)}</td></tr>
              ` : ''}
            </table>
          </div>
        </div>

        <div class="a4-words">
          <strong>Amount in Words :</strong> ${numberToWordsINR(invoiceTotal)}
        </div>

        <div class="a4-decl">
          <div>Prepared By: ${esc(preparedBy)}</div>
          <div style="font-size:9px; margin-top:3px; line-height:1.35;">
            ${!showTaxInvoice
              ? 'PROFORMA INVOICE (PI): This is a pre-settlement estimate statement provided for guest review prior to final settlement.'
              : 'I AGREE THAT I AM RESPONSIBLE FOR THE FULL PAYMENT OF THIS INVOICE, IN THE EVENT IT IS NOT PAID BY THE COMPANY, ORGANISATION OR PERSON INDICATED ABOVE.'}
          </div>
        </div>

        <div class="a4-sign-row">
          <div>
            <div>GUEST SIGNATURE</div>
            <div style="font-size:9.5px; font-weight:600; margin-top:4px;">Date: ${esc(invDate)}</div>
          </div>
          <div style="font-weight:700; font-size:12px;">Thank you for celebrating with us.</div>
          <div>CASHIER / BANQUET SIGNATURE</div>
        </div>
      </div>
    `;

    const html = renderA4Copy('ORIGINAL') + '<div class="page-break"></div>' + renderA4Copy('DUPLICATE');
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
      .a4-sign-row { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 28px; padding: 0 4px; font-size: 10px; font-weight: 700; }
    `;
    return { html, styles, title: invoiceTitle + ' - ' + invNo };
  };

  /**
   * 3. Banquet Advance / Payment Receipt Builder (Exact Guest Settlement .rcp-wrap design)
   */
  window.buildBanquetPaymentReceiptDocument = function (b, pay) {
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
      const bW = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
      const two = (v) => v < 20 ? a[v] : bW[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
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

    const logoUrl = @json(asset('bill-logo.png'));
    const preparedBy = @json(auth()->user()->name ?? 'Banquet Desk');
    const paidAmt = r0(pay.amount ?? 0);
    const menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const totalBill = Math.max(0, r0(Number(b.hall_total || 0) + menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0) - Number(b.discount_amount || 0)));
    const remBal = Math.max(0, r0(totalBill - Number(b.paid_amount || 0)));
    const paidDt = pay.paid_at
      ? new Date(pay.paid_at).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })
      : new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

    const renderRcpCopy = (tag) => `
      <div class="rcp-wrap">
        <div style="text-align:right;font-size:10px;font-weight:700;margin-bottom:4px;">${tag}</div>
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
          <span>BANQUET ${esc(String(pay.payment_type || 'ADVANCE').toUpperCase())} RECEIPT</span>
          <span>${esc(pay.receipt_number || 'RECEIPT')}</span>
        </div>

        <table class="rcp-meta">
          <tr>
            <td class="lbl">Guest Name</td><td>: <strong>${esc(b.guest_name || 'Guest')}</strong></td>
            <td class="lbl">Receipt Date</td><td>: ${esc(paidDt)}</td>
          </tr>
          <tr>
            <td class="lbl">Banquet Hall</td><td>: <strong>${esc(b.hall?.name || '-')}</strong></td>
            <td class="lbl">Booking #</td><td>: <strong>${esc(b.booking_number || '-')}</strong></td>
          </tr>
          <tr>
            <td class="lbl">Payment Mode</td><td>: <strong>${esc(pay.payment_mode || 'Cash')}</strong></td>
            <td class="lbl">Txn / Ref</td><td>: ${esc(pay.reference_no || '-')}</td>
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
              <td>Banquet ${esc(pay.payment_type || 'Advance')} Payment Received (${esc(pay.payment_mode || 'Cash')})${pay.remarks ? ' - ' + esc(pay.remarks) : ''}</td>
              <td class="num"><strong>₹ ${fmt(paidAmt)}</strong></td>
            </tr>
          </tbody>
        </table>

        <div class="rcp-sum">
          <div><strong>Amount in Words:</strong> ${numberToWordsINR(paidAmt)}</div>
          <div style="text-align:right;">
            <div>Total Banquet Bill: <strong>₹ ${fmt(totalBill)}</strong></div>
            <div>Current Balance Due: <strong>₹ ${fmt(remBal)}</strong></div>
          </div>
        </div>

        <div class="rcp-sign">
          <div>Prepared By: ${esc(pay.received_by || preparedBy)}</div>
          <div>GUEST SIGNATURE</div>
          <div>CASHIER / BANQUET SIGNATURE</div>
        </div>
      </div>
    `;

    const html = renderRcpCopy('ORIGINAL') + '<div class="page-break"></div>' + renderRcpCopy('DUPLICATE');
    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 11px; line-height: 1.45; padding: 12mm 14mm; margin: 0; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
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
    return { html, styles, title: 'Banquet Receipt - ' + (pay.receipt_number || '') };
  };

  window.openBanquetPrintWindow = function (doc) {
    if (!doc) return;
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>' + String(doc.title || 'Banquet Print') + '</title><style>' + doc.styles + '</style></he' + 'ad><bo' + 'dy>' + doc.html + '</bo' + 'dy></html>');
    w.document.close();
  };
</script>
