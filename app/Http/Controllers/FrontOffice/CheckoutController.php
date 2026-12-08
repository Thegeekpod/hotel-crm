<?php

namespace App\Http\Controllers\FrontOffice;

use App\Models\Checkout;
use Illuminate\Http\Request;

class CheckoutController extends FolioController
{
    /**
     * Display the checkout master directory
     */
    public function index(Request $request)
    {
        if ($request->query('export') === 'excel') {
            $request->merge(['per_page' => 'all']);
            $data = $this->getFolioIndexData($request);
            $rows = [];
            foreach ($data['serializedFolios'] ?? [] as $idx => $f) {
                $roomsStr = collect($f['rooms'] ?? [])->pluck('room_number')->filter()->implode(', ') ?: 'Unassigned';
                $rows[] = [
                    $idx + 1,
                    $f['reserve_id'] ?? '-',
                    $f['folio_number'] ?? '-',
                    $f['guest_name'] ?? 'Guest',
                    $f['mobile'] ?? '-',
                    $roomsStr,
                    $f['checkin_date_fmt'] ?? ($f['checkin_date'] ?? '-'),
                    $f['checkout_date_fmt'] ?? ($f['checkout_date'] ?? '-'),
                    (int)($f['total_nights'] ?? 1),
                    round((float)($f['payable_amount'] ?? 0), 2),
                    round((float)($f['total_paid'] ?? 0), 2),
                    round((float)($f['balance'] ?? 0), 2),
                    $f['status'] ?? '-',
                ];
            }

            $parts = [];
            if (!empty($data['fromDate']) || !empty($data['toDate'])) {
                $parts[] = 'Period: ' . ($data['fromDate'] ?: 'Start') . ' to ' . ($data['toDate'] ?: 'End');
            }
            if ($request->filled('status') && strtolower((string)$request->status) !== 'all') {
                $parts[] = 'Status: ' . $request->status;
            }
            if ($request->filled('search')) {
                $parts[] = 'Search: ' . trim((string)$request->search);
            }
            $subtitle = !empty($parts) ? implode(' | ', $parts) : 'All Checkout Records';

            return \App\Support\ExcelExportHelper::downloadXls(
                'checkout_list_' . date('Ymd_His') . '.xlsx',
                'HOTEL SAGAR SONNET — CHECKOUT DIRECTORY',
                $subtitle,
                [[
                    'heading' => 'Checkout Records (' . count($rows) . ')',
                    'headers' => ['SL', 'Booking #', 'Folio #', 'Guest Name', 'Mobile', 'Room(s)', 'Check-In', 'Check-Out', 'Nights', 'Payable (₹)', 'Paid (₹)', 'Balance Due (₹)', 'Status'],
                    'rows' => $rows,
                ]]
            );
        }

        $data = $this->getFolioIndexData($request);
        return view('frontoffice.checkout.index', $data);
    }

    /**
     * Display the dedicated Direct Checkout & Settlement page
     */
    public function directPage(Request $request)
    {
        $data = $this->getFolioIndexData($request);
        return view('frontoffice.checkout.direct', $data);
    }

    /**
     * Printable list of all checkouts with the staff member who checked out each guest
     */
    public function printReport(Request $request)
    {
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $search = trim((string) $request->query('search', ''));

        $query = Checkout::with([
            'guest.title',
            'booking',
            'room.floorRelation',
            'room.categoryRelation',
            'checkedOutBy',
        ])->orderByDesc('actual_checkout_at')->orderByDesc('id');

        if (!empty($fromDate)) {
            $query->whereDate('checkout_date', '>=', $fromDate);
        }
        if (!empty($toDate)) {
            $query->whereDate('checkout_date', '<=', $toDate);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('guest', function ($gq) use ($search) {
                    $gq->where('guest_name', 'like', "%{$search}%")
                       ->orWhere('mobile', 'like', "%{$search}%");
                })->orWhereHas('booking', function ($bq) use ($search) {
                    $bq->where('reserve_id', 'like', "%{$search}%");
                })->orWhereHas('room', function ($rq) use ($search) {
                    $rq->where('room_number', 'like', "%{$search}%");
                })->orWhereHas('checkedOutBy', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                });
            });
        }

        $checkouts = $query->get();

        if ($request->query('format') === 'json' || $request->wantsJson()) {
            $rows = $checkouts->map(function ($co) {
                $guestTitle = $co->guest?->title?->name ? $co->guest->title->name . ' ' : '';
                $guestName = $co->guest ? trim($guestTitle . $co->guest->guest_name) : 'Guest';
                $staffName = $co->checkedOutBy?->name ?? 'System / Front Desk';
                $coDate = $co->actual_checkout_at
                    ? $co->actual_checkout_at->format('d M Y, h:i A')
                    : (($co->checkout_date ? $co->checkout_date->format('d M Y') : '-') . ($co->checkout_time ? ', ' . $co->checkout_time : ''));

                return [
                    'checkout_at' => $coDate,
                    'room' => $co->room?->room_number ?? '-',
                    'category' => $co->room?->categoryRelation?->name ?? '',
                    'booking_no' => $co->booking?->reserve_id ?: ($co->booking_id ? 'RES-' . $co->booking_id : '-'),
                    'guest_name' => $guestName,
                    'mobile' => $co->guest?->mobile ?? '-',
                    'nights' => (int) ($co->total_nights ?? 1),
                    'grand_total' => (float) ($co->grand_total ?? 0),
                    'paid_amount' => (float) ($co->paid_amount ?? 0),
                    'balance_amount' => (float) ($co->balance_amount ?? 0),
                    'status' => $co->status ?? 'Checked Out',
                    'staff_name' => $staffName,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'count' => $rows->count(),
                'total_paid' => (float) $checkouts->sum('paid_amount'),
                'total_grand' => (float) $checkouts->sum('grand_total'),
                'printed_at' => now()->format('d M Y, h:i A'),
                'rows' => $rows,
            ]);
        }

        return view('frontoffice.checkout.print', [
            'checkouts' => $checkouts,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'search' => $search,
        ]);
    }
}
