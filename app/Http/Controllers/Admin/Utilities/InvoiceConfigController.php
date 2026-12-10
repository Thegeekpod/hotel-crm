<?php

namespace App\Http\Controllers\Admin\Utilities;

use App\Http\Controllers\Controller;
use App\Models\FolioInvoice;
use Illuminate\Http\Request;

class InvoiceConfigController extends Controller
{
    public function index()
    {
        $config = FolioInvoice::getConfig();
        $previewStart = FolioInvoice::formatFromConfig($config['starting_number'], $config);
        $maxSeq = \Illuminate\Support\Facades\Schema::hasTable('folio_invoices')
            ? (int) (FolioInvoice::whereNotNull('sequence_number')->max('sequence_number') ?? 0)
            : 0;
        $nextSeq = max($config['starting_number'], $maxSeq + 1);
        $nextPreview = FolioInvoice::formatFromConfig($nextSeq, $config);

        return view('admin.utilities.frontoffice.invoice_config', compact(
            'config',
            'previewStart',
            'nextSeq',
            'nextPreview'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'prefix' => 'nullable|string|max:20',
            'suffix' => 'nullable|string|max:20',
            'include_year' => 'nullable|boolean',
            'year_format' => 'nullable|in:YYYY,YY',
            'include_month' => 'nullable|boolean',
            'month_format' => 'nullable|in:MM,MMM',
            'separator' => 'nullable|string|max:5',
            'sequence_position' => 'required|in:start,middle,end,before_suffix,after_suffix',
            'starting_number' => 'required|integer|min:1|max:9999999',
            'padding' => 'required|integer|min:1|max:8',
        ]);

        $saved = FolioInvoice::saveConfig([
            'prefix' => $validated['prefix'] ?? '',
            'suffix' => $validated['suffix'] ?? '',
            'include_year' => $request->boolean('include_year'),
            'year_format' => $validated['year_format'] ?? 'YYYY',
            'include_month' => $request->boolean('include_month'),
            'month_format' => $validated['month_format'] ?? 'MM',
            'separator' => $request->input('separator', '-'),
            'sequence_position' => $validated['sequence_position'],
            'starting_number' => (int) $validated['starting_number'],
            'padding' => (int) $validated['padding'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invoice Number configuration saved successfully!',
            'config' => $saved,
            'preview' => FolioInvoice::formatFromConfig($saved['starting_number'], $saved),
        ]);
    }
}
