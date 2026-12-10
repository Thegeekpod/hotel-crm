<!-- QZ Tray Direct Thermal Printer Setup Modal & Helper -->
<div id="pos-qz-printer-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" style="display: none;">
  <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
    <!-- Header -->
    <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between shrink-0">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center">
          <i class="fa-solid fa-print text-sm"></i>
        </div>
        <div>
          <h3 class="text-sm font-extrabold text-white m-0">Direct Thermal Printer (QZ Tray)</h3>
          <p class="text-[11px] text-slate-300 m-0">Silent direct print without browser print dialog</p>
        </div>
      </div>
      <button type="button" onclick="closePosQzModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center border-0 cursor-pointer">
        <i class="fa-solid fa-xmark text-xs"></i>
      </button>
    </div>

    <!-- Body -->
    <div class="p-5 overflow-y-auto flex-1 space-y-4 text-xs text-slate-700">
      <!-- Live Connection Banner -->
      <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 flex items-center justify-between gap-2 flex-wrap">
        <div class="flex items-center gap-2">
          <span id="qz-modal-dot" class="w-2.5 h-2.5 rounded-full bg-slate-400 inline-block"></span>
          <div>
            <div class="font-extrabold text-slate-800" id="qz-modal-conn-text">Checking QZ Tray...</div>
            <div class="text-[11px] text-slate-500" id="qz-modal-conn-sub">Local QZ Tray app must be running on this PC</div>
          </div>
        </div>
        <button type="button" onclick="posQzConnectAndLoadPrinters(true)" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] border-0 cursor-pointer shadow-2xs">
          <i class="fa-solid fa-arrows-rotate"></i> Connect / Refresh
        </button>
      </div>

      <!-- Enable Direct Print Toggle -->
      <label class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 cursor-pointer">
        <div>
          <div class="font-extrabold text-emerald-900">Enable QZ Direct Print (Skip Print Dialog)</div>
          <div class="text-[11px] text-emerald-700">When QZ Tray is connected, KOT &amp; Bills print straight to printer</div>
        </div>
        <input type="checkbox" id="qz-cfg-enabled" class="w-4 h-4 accent-emerald-600 cursor-pointer" checked>
      </label>

      <!-- Printer Selectors -->
      <div class="grid grid-cols-1 gap-3">
        <div>
          <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1">
            Bill Printer (80mm Thermal)
          </label>
          <select id="qz-cfg-bill-printer" class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:border-indigo-500">
            <option value="">-- Connect QZ Tray to list printers --</option>
          </select>
        </div>

        <div>
          <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1">
            KOT Printer
          </label>
          <select id="qz-cfg-kot-printer" class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:border-indigo-500">
            <option value="">Same as Bill Printer</option>
          </select>
        </div>

        <div>
          <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 mb-1">
            Print Mode
          </label>
          <select id="qz-cfg-format" class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:border-indigo-500">
            <option value="html">HTML 80mm (Exact Receipt Design + ₹ Symbol)</option>
            <option value="escpos">Raw ESC/POS (Fastest + Direct Hardware Auto-Cut)</option>
          </select>
        </div>
      </div>

      <!-- Setup Instructions -->
      <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900 space-y-1">
        <div class="font-extrabold flex items-center gap-1.5">
          <i class="fa-solid fa-circle-info text-amber-600"></i> Windows Setup Steps (RP3160 GOLD(U) 1):
        </div>
        <ol class="list-decimal pl-4 m-0 space-y-0.5">
          <li>Download &amp; install <strong>QZ Tray</strong> (<span class="font-mono">qz.io/download</span>) and run it (icon appears in Windows taskbar tray).</li>
          <li>Click <strong>Connect / Refresh</strong> above. When QZ popup asks permission, tick <strong>"Remember this decision"</strong> &amp; click <strong>Allow</strong>.</li>
          <li>Select <strong>RP3160 GOLD(U) 1</strong>, click <strong>Save Settings</strong>, and click <strong>Test Print</strong>.</li>
        </ol>
      </div>
    </div>

    <!-- Footer -->
    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2 flex-wrap shrink-0">
      <button type="button" onclick="posQzSendTestPrint()" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs border-0 cursor-pointer shadow-2xs">
        <i class="fa-solid fa-vial"></i> Test Print
      </button>
      <div class="flex items-center gap-2">
        <button type="button" onclick="closePosQzModal()" class="h-9 px-4 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-300 cursor-pointer">Close</button>
        <button type="button" onclick="savePosQzSettings()" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs border-0 cursor-pointer shadow-xs">
          <i class="fa-solid fa-floppy-disk"></i> Save Settings
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qz-tray@2.3.0/qz-tray.min.js"></script>
<script>
(function() {
  if (window.__posQzInitialized) return;
  window.__posQzInitialized = true;

  const LS_ENABLED = 'pos_qz_enabled';
  const LS_BILL_PRINTER = 'pos_qz_bill_printer';
  const LS_KOT_PRINTER = 'pos_qz_kot_printer';
  const LS_FORMAT = 'pos_qz_format';

  let cachedPrinters = [];
  let qzConnectingPromise = null;

  function getQzPrefs() {
    const enabledRaw = localStorage.getItem(LS_ENABLED);
    return {
      enabled: enabledRaw === null ? true : (enabledRaw === '1' || enabledRaw === 'true'),
      billPrinter: localStorage.getItem(LS_BILL_PRINTER) || '',
      kotPrinter: localStorage.getItem(LS_KOT_PRINTER) || '',
      format: localStorage.getItem(LS_FORMAT) || 'html',
    };
  }

  function updateStatusUi(connected, textOverride) {
    const prefs = getQzPrefs();
    const activePrinter = prefs.billPrinter || '';
    const dot = document.getElementById('qz-modal-dot');
    const connTxt = document.getElementById('qz-modal-conn-text');
    const connSub = document.getElementById('qz-modal-conn-sub');
    const pill = document.getElementById('btn-pos-qz-status');

    if (dot && connTxt && connSub) {
      if (connected) {
        dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block';
        connTxt.textContent = textOverride || 'QZ Tray Connected';
        connSub.textContent = activePrinter ? `Selected: ${activePrinter}` : 'Select your thermal printer below';
      } else {
        dot.className = 'w-2.5 h-2.5 rounded-full bg-rose-500 inline-block';
        connTxt.textContent = textOverride || 'QZ Tray Not Connected';
        connSub.textContent = 'Start QZ Tray on Windows PC, then click Connect / Refresh';
      }
    }

    if (pill) {
      if (connected && prefs.enabled && activePrinter) {
        pill.className = 'bg-emerald-600/90 hover:bg-emerald-500 text-white font-sans font-bold px-2.5 py-1 rounded-md text-[10.5px] inline-flex items-center gap-1.5 transition-colors border border-emerald-400/40 cursor-pointer';
        const shortName = activePrinter.length > 18 ? activePrinter.slice(0, 17) + '…' : activePrinter;
        pill.innerHTML = `<i class="fa-solid fa-print text-[10px]"></i> QZ: ${escapeQzHtml(shortName)}`;
        pill.title = `Direct Silent Print Active (${activePrinter}) — Click to configure`;
      } else if (connected) {
        pill.className = 'bg-amber-600 hover:bg-amber-500 text-white font-sans font-bold px-2.5 py-1 rounded-md text-[10.5px] inline-flex items-center gap-1.5 transition-colors border border-amber-400/40 cursor-pointer';
        pill.innerHTML = `<i class="fa-solid fa-print text-[10px]"></i> QZ: Pick Printer`;
        pill.title = 'QZ Tray connected — click to pick RP3160 printer';
      } else {
        pill.className = 'bg-slate-700 hover:bg-slate-600 text-slate-200 font-sans font-bold px-2.5 py-1 rounded-md text-[10.5px] inline-flex items-center gap-1.5 transition-colors border border-slate-500/50 cursor-pointer';
        pill.innerHTML = `<i class="fa-solid fa-print text-[10px]"></i> QZ: Off`;
        pill.title = 'Click to setup QZ Tray Direct Print (No Print Dialog)';
      }
    }
  }

  function escapeQzHtml(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  }

  function populatePrinterDropdowns(printers) {
    const prefs = getQzPrefs();
    let billSel = prefs.billPrinter;
    let kotSel = prefs.kotPrinter;

    // Auto-select RP3160 / POS thermal printer if none chosen yet
    if (!billSel && Array.isArray(printers) && printers.length > 0) {
      const rpMatch = printers.find(p => /rp3160|rp-3160|pos|80mm|thermal|rongta|tvs/i.test(p));
      billSel = rpMatch || printers[0];
      localStorage.setItem(LS_BILL_PRINTER, billSel);
      if (localStorage.getItem(LS_ENABLED) === null) {
        localStorage.setItem(LS_ENABLED, '1');
      }
    }

    const billEl = document.getElementById('qz-cfg-bill-printer');
    const kotEl = document.getElementById('qz-cfg-kot-printer');
    if (billEl) {
      billEl.innerHTML = printers.length
        ? printers.map(p => `<option value="${escapeQzHtml(p)}" ${p === billSel ? 'selected' : ''}>${escapeQzHtml(p)}</option>`).join('')
        : '<option value="">No printers found</option>';
    }
    if (kotEl) {
      kotEl.innerHTML = `<option value="">Same as Bill Printer</option>` +
        printers.map(p => `<option value="${escapeQzHtml(p)}" ${p === kotSel ? 'selected' : ''}>${escapeQzHtml(p)}</option>`).join('');
    }
  }

  async function ensureQzConnected(showErrors = false) {
    if (typeof qz === 'undefined') {
      updateStatusUi(false, 'QZ Library Not Loaded');
      return false;
    }
    if (qz.websocket.isActive()) {
      return true;
    }
    if (qzConnectingPromise) {
      return qzConnectingPromise;
    }
    qzConnectingPromise = (async () => {
      try {
        await qz.websocket.connect({ retries: 1, delay: 1 });
        updateStatusUi(true);
        return true;
      } catch (err) {
        updateStatusUi(false);
        if (showErrors) {
          alert('QZ Tray could not connect. Make sure QZ Tray is installed and running in Windows system tray.\n\nDetails: ' + (err?.message || err));
        }
        return false;
      } finally {
        qzConnectingPromise = null;
      }
    })();
    return qzConnectingPromise;
  }

  window.posQzConnectAndLoadPrinters = async function(showErrors = false) {
    const ok = await ensureQzConnected(showErrors);
    if (!ok) return false;
    try {
      const list = await qz.printers.find();
      cachedPrinters = Array.isArray(list) ? list : (list ? [list] : []);
      populatePrinterDropdowns(cachedPrinters);
      updateStatusUi(true);
      return true;
    } catch (err) {
      updateStatusUi(false, 'Printer List Failed');
      if (showErrors) {
        alert('Connected to QZ Tray, but failed to fetch printers: ' + (err?.message || err));
      }
      return false;
    }
  };

  window.openPosQzModal = async function() {
    const modal = document.getElementById('pos-qz-printer-modal');
    if (!modal) return;
    const prefs = getQzPrefs();
    const enEl = document.getElementById('qz-cfg-enabled');
    const fmtEl = document.getElementById('qz-cfg-format');
    if (enEl) enEl.checked = prefs.enabled;
    if (fmtEl) fmtEl.value = prefs.format || 'html';
    modal.style.display = 'flex';
    await window.posQzConnectAndLoadPrinters(false);
  };

  window.closePosQzModal = function() {
    const modal = document.getElementById('pos-qz-printer-modal');
    if (modal) modal.style.display = 'none';
  };

  window.savePosQzSettings = function() {
    const enEl = document.getElementById('qz-cfg-enabled');
    const billEl = document.getElementById('qz-cfg-bill-printer');
    const kotEl = document.getElementById('qz-cfg-kot-printer');
    const fmtEl = document.getElementById('qz-cfg-format');

    localStorage.setItem(LS_ENABLED, enEl && enEl.checked ? '1' : '0');
    if (billEl && billEl.value) localStorage.setItem(LS_BILL_PRINTER, billEl.value);
    if (kotEl) localStorage.setItem(LS_KOT_PRINTER, kotEl.value || '');
    if (fmtEl && fmtEl.value) localStorage.setItem(LS_FORMAT, fmtEl.value);

    updateStatusUi(typeof qz !== 'undefined' && qz.websocket.isActive());
    window.closePosQzModal();
    if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast('QZ Direct Printer settings saved.', 'success');
    }
  };

  // Convert HTML ticket snippet into clean 48-col ESC/POS commands + auto-cut
  function buildEscPosFromTicketHtml(snippetHtml) {
    const wrap = document.createElement('div');
    wrap.innerHTML = snippetHtml;
    const norm = (str) => String(str || '').replace(/₹/g, 'Rs.').replace(/\s+/g, ' ').trim();
    const padLR = (l, r, w = 48) => {
      const ls = String(l || '');
      const rs = String(r || '');
      const gap = Math.max(1, w - ls.length - rs.length);
      return (ls + ' '.repeat(gap) + rs).slice(0, w);
    };
    const hr = '-'.repeat(48);
    const cmds = ['\x1B\x40']; // Initialize printer

    const root = wrap.firstElementChild || wrap;
    const textLines = [];
    const headerLines = Array.from(root.querySelectorAll('h3, h3 ~ div')).map(el => norm(el.textContent)).filter(Boolean);

    cmds.push('\x1B\x61\x01'); // Center
    cmds.push('\x1B\x45\x01\x1D\x21\x11' + (norm(root.querySelector('h3')?.textContent) || 'HOTEL SAGAR SONNET') + '\n');
    cmds.push('\x1D\x21\x00\x1B\x45\x00');
    headerLines.slice(0, 8).forEach(l => {
      if (l && l.length <= 60) cmds.push(l + '\n');
    });
    cmds.push('\x1B\x61\x00' + hr + '\n'); // Left

    // Collect metadata rows, badges, tables, totals, notes in document order
    const metaWalk = (node) => {
      if (!node || node.nodeType !== 1) return;
      if (node.style && node.style.display === 'none') return;
      if (node.classList.contains('hidden')) return;
      if (node.tagName === 'H3') return;

      if (node.classList.contains('divider-line')) {
        cmds.push(hr + '\n');
        return;
      }
      if (node.tagName === 'TABLE') {
        node.querySelectorAll('tr').forEach(tr => {
          const cells = Array.from(tr.children).map(c => norm(c.textContent));
          if (cells.length === 2) {
            cmds.push(padLR(cells[0].slice(0, 38), cells[1], 48) + '\n');
          } else if (cells.length === 4) {
            const itemCol = cells[0].slice(0, 22).padEnd(23, ' ');
            const qtyCol = cells[1].padStart(4, ' ');
            const rateCol = cells[2].padStart(9, ' ');
            const amtCol = cells[3].padStart(10, ' ');
            cmds.push((itemCol + ' ' + qtyCol + ' ' + rateCol + amtCol).slice(0, 48) + '\n');
          } else if (cells.length === 3) {
            cmds.push(padLR(cells[0].slice(0, 28) + ' x' + cells[1], cells[2], 48) + '\n');
          }
        });
        return;
      }
      if (node.classList.contains('flex') && node.children.length === 2) {
        const l = norm(node.children[0].textContent);
        const r = norm(node.children[1].textContent);
        if (l || r) cmds.push(padLR(l, r, 48) + '\n');
        return;
      }
      // Leaf line block (e.g., Guest Name, Table/Room, Badge header, Signature, Thank you)
      const hasBlockChildren = Array.from(node.children).some(ch => ['DIV', 'TABLE', 'UL', 'OL'].includes(ch.tagName));
      if (!hasBlockChildren) {
        const line = norm(node.textContent);
        if (line) {
          if (node.classList.contains('text-center')) {
            cmds.push('\x1B\x61\x01' + line + '\n\x1B\x61\x00');
          } else {
            cmds.push(line.slice(0, 48) + '\n');
          }
        }
        return;
      }
      Array.from(node.children).forEach(metaWalk);
    };

    const firstDivider = root.querySelector('.divider-line');
    let seenHeaderBlock = !firstDivider;
    Array.from(root.children).forEach(ch => {
      if (!seenHeaderBlock) {
        if (ch === firstDivider) {
          seenHeaderBlock = true;
          cmds.push(hr + '\n');
        }
        return;
      }
      metaWalk(ch);
    });
    cmds.push('\n\n\n\n\n');
    cmds.push('\x1D\x56\x41\x03'); // Partial/Full Auto Cut
    return cmds;
  }

  window.posQzPrintJobs = async function(jobs, thermalCss) {
    const prefs = getQzPrefs();
    if (!prefs.enabled) return false;
    if (typeof qz === 'undefined') return false;

    const ok = await ensureQzConnected(false);
    if (!ok) return false;

    if (!cachedPrinters.length) {
      try {
        const list = await qz.printers.find();
        cachedPrinters = Array.isArray(list) ? list : (list ? [list] : []);
        populatePrinterDropdowns(cachedPrinters);
      } catch (_) {}
    }

    const updatedPrefs = getQzPrefs();
    let defaultPrinter = updatedPrefs.billPrinter;
    if (!defaultPrinter) {
      try { defaultPrinter = await qz.printers.getDefault(); } catch (_) {}
    }
    if (!defaultPrinter) return false;

    try {
      for (let i = 0; i < jobs.length; i++) {
        const job = jobs[i];
        const targetPrinter = (job.kind === 'kitchen' && updatedPrefs.kotPrinter)
          ? updatedPrefs.kotPrinter
          : defaultPrinter;

        if (updatedPrefs.format === 'escpos') {
          const cfg = qz.configs.create(targetPrinter, { copies: 1 });
          const rawCmds = buildEscPosFromTicketHtml(job.html);
          await qz.print(cfg, rawCmds);
        } else {
          const cfg = qz.configs.create(targetPrinter, {
            units: 'mm',
            margins: { top: 0, right: 0, bottom: 0, left: 0 },
            colorType: 'grayscale',
            scaleContent: true,
            copies: 1,
          });
          const fullHtml = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>' +
            thermalCss +
            '</style></head><body>' +
            job.html +
            '<div style="height:5mm;"></div></body></html>';

          await qz.print(cfg, [{
            type: 'pixel',
            format: 'html',
            flavor: 'plain',
            data: fullHtml,
            options: { pageWidth: 78 },
          }]);
        }

        // Wait cleanly between separate bill copies so RP3160 finishes cutting Copy 1 before Copy 2
        if (i + 1 < jobs.length) {
          await new Promise(r => setTimeout(r, 950));
        }
      }
      return true;
    } catch (err) {
      console.error('QZ Tray print failed, falling back to browser print:', err);
      return false;
    }
  };

  window.posQzSendTestPrint = async function() {
    const billEl = document.getElementById('qz-cfg-bill-printer');
    const fmtEl = document.getElementById('qz-cfg-format');
    if (billEl && billEl.value) localStorage.setItem(LS_BILL_PRINTER, billEl.value);
    if (fmtEl && fmtEl.value) localStorage.setItem(LS_FORMAT, fmtEl.value);
    localStorage.setItem(LS_ENABLED, '1');

    const ok = await window.posQzConnectAndLoadPrinters(true);
    if (!ok) return;

    const testHtml = `
      <div class="kot-ticket-slip" style="width:100%;font-family:Arial,sans-serif;font-size:11px;">
        <h3 style="text-align:center;margin:0 0 2px;font-size:13.5px;">HOTEL SAGAR SONNET</h3>
        <div style="text-align:center;">QZ TRAY DIRECT PRINT TEST</div>
        <div class="divider-line" style="border-bottom:1px dashed #000;margin:5px 0;"></div>
        <div class="flex justify-between" style="display:flex;justify-content:space-between;">
          <span>Printer:</span><span>${escapeQzHtml(getQzPrefs().billPrinter || 'RP3160')}</span>
        </div>
        <div class="flex justify-between" style="display:flex;justify-content:space-between;">
          <span>Status:</span><span>OK - Direct Print</span>
        </div>
        <div class="divider-line" style="border-bottom:1px dashed #000;margin:5px 0;"></div>
        <div style="text-align:center;font-weight:700;">THANK YOU VISIT AGAIN</div>
      </div>`;
    const testCss = `@page { size: 80mm auto; margin: 2mm 0; } body { font-family: Arial, Helvetica, sans-serif; padding: 4px 12px !important; font-size: 11px; color: #000; margin: 0 auto !important; width: 100%; max-width: 80mm; box-sizing: border-box; background: #fff; }`;

    const printed = await window.posQzPrintJobs([{ html: testHtml, kind: 'guest' }], testCss);
    if (!printed) {
      alert('Test print failed. Check QZ Tray log or selected printer.');
    }
  };

  document.addEventListener('DOMContentLoaded', function() {
    updateStatusUi(false);
    setTimeout(() => {
      window.posQzConnectAndLoadPrinters(false);
    }, 500);
  });
})();
</script>
