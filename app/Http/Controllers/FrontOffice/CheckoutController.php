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

        return view('frontoffice.checkout.print', [
            'checkouts' => $checkouts,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'search' => $search,
        ]);
    }
}
