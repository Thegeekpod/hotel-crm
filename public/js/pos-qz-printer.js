/**
 * Shared QZ Tray Direct Thermal Printer Bridge for Hotel POS (80mm Roll / RP3160 GOLD etc.)
 * Silently prints sequential cut-separated thermal jobs directly to Windows/Mac QZ Tray
 * with automatic fallback to browser iframe print if QZ Tray is not running or disabled.
 */
(function (window) {
  'use strict';

  const STORAGE_PRINTER_KEY = 'pos_qz_printer_name';
  const STORAGE_ENABLED_KEY = 'pos_qz_direct_enabled';

  let securityConfigured = false;
  let cachedCertPem = null;
  let connectPromise = null;
  let lastPrinters = [];
  let lastStatus = 'idle'; // idle | connecting | connected | disconnected | error
  let lastError = '';

  function configureSecurity() {
    if (securityConfigured || typeof qz === 'undefined') return;
    const cfg = window.POS_QZ_CONFIG || {};
    try {
      qz.security.setCertificatePromise(function (resolve, reject) {
        if (cachedCertPem) {
          resolve(cachedCertPem);
          return;
        }
        if (!cfg.certificateUrl) {
          resolve();
          return;
        }
        fetch(cfg.certificateUrl, {
          credentials: 'same-origin',
          cache: 'no-store',
          headers: { 'Accept': 'text/plain' }
        })
          .then((res) => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text();
          })
          .then((pem) => {
            cachedCertPem = pem;
            resolve(pem);
          })
          .catch((err) => {
            console.warn('QZ certificate fetch failed:', err);
            reject(err);
          });
      });

      if (typeof qz.security.setSignatureAlgorithm === 'function') {
        qz.security.setSignatureAlgorithm('SHA512');
      }

      qz.security.setSignaturePromise(function (toSign) {
        return function (resolve, reject) {
          if (!cfg.signUrl) {
            resolve();
            return;
          }
          fetch(cfg.signUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': cfg.csrfToken || '',
              'Accept': 'text/plain'
            },
            body: JSON.stringify({ request: toSign })
          })
            .then((res) => {
              if (!res.ok) throw new Error('Sign HTTP ' + res.status);
              return res.text();
            })
            .then(resolve)
            .catch((err) => {
              console.warn('QZ signature failed:', err);
              reject(err);
            });
        };
      });

      securityConfigured = true;
    } catch (e) {
      console.warn('QZ security setup note:', e);
    }
  }

  function isDirectEnabled() {
    try {
      return localStorage.getItem(STORAGE_ENABLED_KEY) !== '0';
    } catch (_) {
      return true;
    }
  }

  function setDirectEnabled(enabled) {
    try {
      localStorage.setItem(STORAGE_ENABLED_KEY, enabled ? '1' : '0');
    } catch (_) {}
    updateBadges();
  }

  function getSavedPrinter() {
    try {
      return localStorage.getItem(STORAGE_PRINTER_KEY) || '';
    } catch (_) {
      return '';
    }
  }

  function setSavedPrinter(name) {
    try {
      if (name) {
        localStorage.setItem(STORAGE_PRINTER_KEY, name);
      } else {
        localStorage.removeItem(STORAGE_PRINTER_KEY);
      }
    } catch (_) {}
    updateBadges();
  }

  function updateBadges() {
    const enabled = isDirectEnabled();
    const printer = getSavedPrinter();
    const badges = document.querySelectorAll('[data-pos-qz-badge]');
    badges.forEach((el) => {
      if (!enabled) {
        el.className = el.getAttribute('data-class-off')
          || 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10.5px] font-bold bg-slate-700 text-slate-300 border border-slate-600 cursor-pointer transition-colors';
        el.innerHTML = '<i class="fa-solid fa-print text-[10px]"></i> QZ Direct: OFF';
        return;
      }

      if (lastStatus === 'connected' && printer) {
        el.className = el.getAttribute('data-class-on')
          || 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10.5px] font-bold bg-emerald-600/20 text-emerald-300 border border-emerald-500/50 hover:bg-emerald-600/30 cursor-pointer transition-colors';
        el.innerHTML = '<i class="fa-solid fa-print text-[10px]"></i> QZ: ' + escapeHtml(printer);
      } else if (lastStatus === 'connecting') {
        el.className = el.getAttribute('data-class-warn')
          || 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10.5px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 cursor-pointer transition-colors';
        el.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-[10px]"></i> QZ Connecting...';
      } else {
        el.className = el.getAttribute('data-class-warn')
          || 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10.5px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 hover:bg-amber-500/30 cursor-pointer transition-colors';
        el.innerHTML = printer
          ? '<i class="fa-solid fa-plug-circle-exclamation text-[10px]"></i> QZ Disconnected (' + escapeHtml(printer) + ')'
          : '<i class="fa-solid fa-plug-circle-exclamation text-[10px]"></i> Setup QZ Printer';
      }
    });

    const modalStatusEl = document.getElementById('pos-qz-modal-status');
    if (modalStatusEl) {
      if (lastStatus === 'connected') {
        modalStatusEl.innerHTML = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> QZ Tray Connected' + (printer ? ' &bull; Active: ' + escapeHtml(printer) : '') + '</span>';
      } else if (lastStatus === 'connecting') {
        modalStatusEl.innerHTML = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold"><i class="fa-solid fa-spinner fa-spin"></i> Connecting to QZ Tray...</span>';
      } else {
        modalStatusEl.innerHTML = '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold"><span class="w-2 h-2 rounded-full bg-rose-500"></i> Not Connected' + (lastError ? ' (' + escapeHtml(lastError) + ')' : '') + '</span>';
      }
    }
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function (m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
  }

  async function ensureConnected() {
    if (typeof qz === 'undefined') {
      lastStatus = 'error';
      lastError = 'qz-tray.js not loaded';
      updateBadges();
      throw new Error(lastError);
    }

    configureSecurity();

    if (qz.websocket.isActive()) {
      lastStatus = 'connected';
      lastError = '';
      updateBadges();
      return true;
    }

    if (connectPromise) {
      return connectPromise;
    }

    lastStatus = 'connecting';
    lastError = '';
    updateBadges();

    connectPromise = qz.websocket.connect({ retries: 1, delay: 0.4 })
      .then(() => {
        lastStatus = 'connected';
        lastError = '';
        updateBadges();
        return true;
      })
      .catch((err) => {
        lastStatus = 'disconnected';
        lastError = err && err.message ? err.message : 'QZ Tray not running';
        updateBadges();
        throw err;
      })
      .finally(() => {
        connectPromise = null;
      });

    return connectPromise;
  }

  function pickPreferredThermalPrinter(printers) {
    if (!Array.isArray(printers) || printers.length === 0) return '';
    const patterns = [/rp3160/i, /rongta/i, /tvs/i, /pos[-\s]?80/i, /80mm/i, /thermal/i, /receipt/i, /epson.*tm/i, /xprinter/i];
    for (const pat of patterns) {
      const match = printers.find((p) => pat.test(String(p)));
      if (match) return match;
    }
    return '';
  }

  async function resolvePrinter(forceRefreshList = false) {
    await ensureConnected();

    const savedBefore = getSavedPrinter();
    if (!forceRefreshList && savedBefore) {
      return savedBefore;
    }

    let printers = lastPrinters;
    if (forceRefreshList || !Array.isArray(printers) || printers.length === 0) {
      const found = await qz.printers.find();
      printers = Array.isArray(found) ? found : (found ? [found] : []);
      lastPrinters = printers;
    }

    const saved = getSavedPrinter();
    if (saved && printers.includes(saved)) {
      return saved;
    }

    const autoThermal = pickPreferredThermalPrinter(printers);
    if (autoThermal) {
      setSavedPrinter(autoThermal);
      return autoThermal;
    }

    try {
      const def = await qz.printers.getDefault();
      if (def) {
        setSavedPrinter(def);
        return def;
      }
    } catch (_) {}

    if (printers.length > 0) {
      setSavedPrinter(printers[0]);
      return printers[0];
    }

    throw new Error('No printers found on system');
  }

  function buildFullHtmlDocument(bodyHtml, thermalCss, title) {
    return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
      + escapeHtml(title || 'POS Thermal Slip')
      + '</title><style>'
      + (thermalCss || '')
      + '</style></head><body>'
      + bodyHtml
      + '<div style="height:5mm;"></div></body></html>';
  }

  function printIframeFallback(jobs, thermalCss, jobTitle) {
    if (window.__posPrintTimer) {
      clearTimeout(window.__posPrintTimer);
      window.__posPrintTimer = null;
    }
    document.querySelectorAll('iframe.pos-kot-print-frame, #kot-print-frame').forEach((el) => el.remove());

    const printRunId = Date.now();
    const runJob = (idx) => {
      if (idx >= jobs.length) return;

      const iframe = document.createElement('iframe');
      iframe.id = `kot-print-frame-${printRunId}-${idx}`;
      iframe.className = 'pos-kot-print-frame';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);

      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write(buildFullHtmlDocument(jobs[idx], thermalCss, `${jobTitle || 'Thermal Ticket'} Copy ${idx + 1}`));
      doc.close();

      let advanced = false;
      const triggerNext = () => {
        if (advanced) return;
        advanced = true;
        try { if (iframe.contentWindow) iframe.contentWindow.onafterprint = null; } catch (_) {}
        setTimeout(() => { try { iframe.remove(); } catch (_) {} }, 300);
        if (idx + 1 < jobs.length) {
          window.__posPrintTimer = setTimeout(() => runJob(idx + 1), 2200);
        }
      };
      try {
        iframe.contentWindow.onafterprint = triggerNext;
      } catch (_) {}

      setTimeout(() => {
        if (!iframe.contentWindow) return;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
      }, 280);
    };

    runJob(0);
  }

  async function printThermalJobs(jobs, thermalCss, jobTitle, customFallbackFn) {
    if (!Array.isArray(jobs) || jobs.length === 0) return false;
    const fallback = typeof customFallbackFn === 'function'
      ? customFallbackFn
      : () => printIframeFallback(jobs, thermalCss, jobTitle);
    return printJobs(jobs, thermalCss, jobTitle, fallback);
  }

  async function printJobs(jobs, thermalCss, jobTitle, fallbackFn) {
    if (!Array.isArray(jobs) || jobs.length === 0) return false;

    if (!isDirectEnabled()) {
      if (typeof fallbackFn === 'function') fallbackFn();
      return false;
    }

    try {
      const printerName = await resolvePrinter(false);

      for (let i = 0; i < jobs.length; i++) {
        const cfg = qz.configs.create(printerName, {
          size: { width: 80 },
          units: 'mm',
          margins: { top: 0, right: 0, bottom: 0, left: 0 },
          scaleContent: true,
          rasterize: true,
          colorType: 'blackwhite',
          jobName: `${jobTitle || 'POS Slip'} (${i + 1}/${jobs.length})`,
        });

        const htmlDoc = buildFullHtmlDocument(jobs[i], thermalCss, `${jobTitle || 'POS Slip'} ${i + 1}`);
        await qz.print(cfg, [{
          type: 'pixel',
          format: 'html',
          flavor: 'plain',
          data: htmlDoc,
        }]);

        // Give Windows spooler & RP3160 auto-cutter clean breathing room between separate copies
        if (i + 1 < jobs.length) {
          await new Promise((resolve) => setTimeout(resolve, 1600));
        }
      }

      return true;
    } catch (err) {
      console.warn('QZ Tray print failed, falling back to browser print:', err);
      lastStatus = 'disconnected';
      lastError = err && err.message ? err.message : 'Connection failed';
      updateBadges();

      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('QZ Tray connected নয় — Browser Print খোলা হচ্ছে। (Header-এ QZ Setup দেখুন)', 'warning');
      }
      if (typeof fallbackFn === 'function') {
        fallbackFn();
      }
      return false;
    }
  }

  async function refreshModalPrinters() {
    const sel = document.getElementById('pos-qz-printer-select');
    if (sel) {
      sel.innerHTML = '<option value="">Loading Windows/Mac printers...</option>';
    }
    try {
      const activePrinter = await resolvePrinter(true);
      if (sel) {
        sel.innerHTML = '';
        if (lastPrinters.length === 0) {
          sel.innerHTML = '<option value="">No printers detected</option>';
        } else {
          lastPrinters.forEach((p) => {
            const opt = document.createElement('option');
            opt.value = p;
            opt.textContent = p;
            if (p === activePrinter) opt.selected = true;
            sel.appendChild(opt);
          });
        }
      }
      updateBadges();
    } catch (err) {
      if (sel) {
        const saved = getSavedPrinter();
        sel.innerHTML = saved
          ? `<option value="${escapeHtml(saved)}" selected>${escapeHtml(saved)} (Saved)</option>`
          : '<option value="">Connect QZ Tray first to load printers</option>';
      }
      updateBadges();
    }
  }

  function openSetupModal() {
    const modal = document.getElementById('pos-qz-setup-modal');
    if (!modal) return;
    const chk = document.getElementById('pos-qz-direct-toggle');
    if (chk) chk.checked = isDirectEnabled();
    modal.style.display = 'flex';
    refreshModalPrinters();
  }

  function closeSetupModal() {
    const modal = document.getElementById('pos-qz-setup-modal');
    if (modal) modal.style.display = 'none';
  }

  function saveSetup() {
    const sel = document.getElementById('pos-qz-printer-select');
    const chk = document.getElementById('pos-qz-direct-toggle');
    if (sel && sel.value) {
      setSavedPrinter(sel.value);
    }
    if (chk) {
      setDirectEnabled(chk.checked);
    }
    closeSetupModal();
    if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      PmsAlert.toast('POS Printer settings saved.', 'success');
    }
  }

  async function sendTestPrint() {
    const sel = document.getElementById('pos-qz-printer-select');
    if (sel && sel.value) {
      setSavedPrinter(sel.value);
    }
    const testCss = `
      body { font-family: Arial, Helvetica, sans-serif; padding: 6px 12px !important; font-size: 11px; color: #000; margin: 0 auto !important; width: 100%; max-width: 80mm; box-sizing: border-box; background: #fff; }
      .divider-line { border-bottom: 1px dashed #000; margin: 6px 0; }
    `;
    const printerLabel = escapeHtml(getSavedPrinter() || 'Thermal Printer');
    const testHtml = `
      <div style="text-align:center;font-weight:700;font-size:13px;">HOTEL SAGAR SONNET</div>
      <div style="text-align:center;font-size:10.5px;">QZ Tray Direct Print Test</div>
      <div class="divider-line"></div>
      <div><strong>Printer:</strong> ${printerLabel}</div>
      <div><strong>Width:</strong> 80mm (12px side margin)</div>
      <div><strong>Time:</strong> ${escapeHtml(new Date().toLocaleString())}</div>
      <div class="divider-line"></div>
      <div style="text-align:center;font-weight:700;">OK - AUTO CUT READY</div>
    `;
    await printJobs([testHtml], testCss, 'QZ Test Slip', function () {
      alert('QZ Tray is not connected yet. Start QZ Tray on Windows first.');
    });
  }

  async function tryConnectSilent() {
    if (!isDirectEnabled()) {
      updateBadges();
      return;
    }
    try {
      if (getSavedPrinter()) {
        await ensureConnected();
      } else {
        await resolvePrinter(true);
      }
    } catch (_) {
      // Quietly stay in disconnected state if QZ Tray isn't running on current device
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    updateBadges();
    setTimeout(tryConnectSilent, 400);
  });

  window.PosQzPrinter = {
    ensureConnected,
    resolvePrinter,
    printJobs,
    printThermalJobs,
    openSetupModal,
    closeSetupModal,
    saveSetup,
    refreshModalPrinters,
    sendTestPrint,
    isDirectEnabled,
    setDirectEnabled,
    getSavedPrinter,
    setSavedPrinter,
  };
})(window);
