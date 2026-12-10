{{-- QZ Tray Direct Thermal Printer Setup Modal & Scripts --}}
<div id="pos-qz-setup-modal" style="display: none;" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 flex items-center justify-center">
          <i class="fa-solid fa-print text-sm"></i>
        </div>
        <div>
          <h3 class="text-sm font-black tracking-tight m-0">Direct Thermal Print (QZ Tray)</h3>
          <p class="text-[11px] text-slate-300 m-0">Silent 80mm KOT &amp; Bill Print (No Print Dialog)</p>
        </div>
      </div>
      <button type="button" onclick="PosQzPrinter.closeSetupModal()" class="w-7 h-7 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 flex items-center justify-center cursor-pointer border-0">
        <i class="fa-solid fa-xmark text-xs"></i>
      </button>
    </div>

    <div class="p-5 flex flex-col gap-4 text-xs">
      <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-xl p-3">
        <div id="pos-qz-modal-status" class="min-w-0">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-200 text-slate-700 text-xs font-bold">Checking QZ Tray...</span>
        </div>
        <button type="button" onclick="PosQzPrinter.refreshModalPrinters()" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] cursor-pointer shrink-0">
          <i class="fa-solid fa-rotate"></i> Refresh
        </button>
      </div>

      <div>
        <label class="block font-bold text-slate-700 mb-1.5" for="pos-qz-printer-select">
          Select Thermal Printer (e.g. RP3160 GOLD(U) 1)
        </label>
        <select id="pos-qz-printer-select" class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-slate-900 font-semibold text-xs focus:outline-none focus:border-indigo-500">
          <option value="">Click Refresh after starting QZ Tray...</option>
        </select>
        <p class="text-[11px] text-slate-500 mt-1">
          Auto-detects thermal printers like <strong>RP3160 GOLD(U) 1</strong> automatically. Saved per browser.
        </p>
      </div>

      <label class="flex items-center justify-between gap-3 bg-emerald-50/70 border border-emerald-200 rounded-xl p-3 cursor-pointer">
        <div>
          <div class="font-extrabold text-emerald-900">Enable Direct Silent Printing</div>
          <div class="text-[11px] text-emerald-700">Skip Print Dialog box &amp; print directly via QZ Tray</div>
        </div>
        <input type="checkbox" id="pos-qz-direct-toggle" checked class="w-4 h-4 accent-emerald-600 cursor-pointer">
      </label>

      <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-[11px] text-amber-900 leading-relaxed">
        <div class="flex items-center justify-between gap-2 mb-1">
          <strong>Remove QZ Popup Permanently:</strong>
          <a href="{{ route('pos.qz.certificate', ['download' => 1]) }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[10.5px] no-underline">
            <i class="fa-solid fa-certificate text-[9px]"></i> Download .crt
          </a>
        </div>
        <ol class="list-decimal pl-4 mt-1 space-y-0.5 mb-0">
          <li>This site now signs requests with <strong>Hotel Sagar Sonnet POS</strong> certificate.</li>
          <li><strong>Quickest:</strong> Tick <strong>Remember this decision</strong> &rarr; click <strong>Allow</strong> once (never repeats).</li>
          <li><strong>Zero-Popup Whitelist:</strong> Click <strong>Download .crt</strong> above, then open Windows tray <strong>QZ Tray &rarr; Advanced &rarr; Site Manager &rarr; +</strong> and add that <code>.crt</code> file.</li>
        </ol>
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
      <button type="button" onclick="PosQzPrinter.sendTestPrint()" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-800 font-bold text-xs cursor-pointer">
        <i class="fa-solid fa-receipt text-indigo-600"></i> Test Print
      </button>
      <div class="flex items-center gap-2">
        <button type="button" onclick="PosQzPrinter.closeSetupModal()" class="h-9 px-3.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs cursor-pointer">
          Close
        </button>
        <button type="button" onclick="PosQzPrinter.saveSetup()" class="h-9 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer">
          Save Settings
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  window.POS_QZ_CONFIG = {
    certificateUrl: @json(route('pos.qz.certificate')),
    signUrl: @json(route('pos.qz.sign')),
    csrfToken: @json(csrf_token())
  };
</script>
<script src="{{ asset('js/qz-tray.js') }}"></script>
<script src="{{ asset('js/pos-qz-printer.js') }}"></script>
