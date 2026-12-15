<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\BanquateBookingPayment;
use App\Models\BanquateHallBooking;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Payment;
use App\Models\PaymentMode;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\PosItem;
use App\Models\StoreMovement;
use App\Models\RoomServiceOrder;
use App\Services\FoodAdvanceService;
use App\Support\ExcelExportHelper;

class AccountsController extends Controller
{
    /**
     * Display consolidated Hotel Sagar Sonnet Accounts, Financial Ledgers & Audits.
     * Integrates Front Office, POS Restaurant Sales, and Stores/Procurement.
     */
    public function index(Request $request)
    {
        return view('accounts.index', $this->buildAccountsData($request));
    }

    /**
     * Build Accounts report dataset for both view and Excel export.
     */
    protected function buildAccountsData(Request $request): array
    {
        $filterType = $request->input('date_filter', 'all');
        $search = trim($request->input('search', ''));
        $companyFilter = trim($request->input('company', ''));
        $today = Carbon::today();

        // 1. Determine Start and End timestamps
        switch ($filterType) {
            case 'yesterday':
                $startDate = Carbon::yesterday()->startOfDay();
                $endDate = Carbon::yesterday()->endOfDay();
                $filterLabel = 'Yesterday (' . $startDate->format('d M Y') . ')';
                break;
            case 'this_week':
                $startDate = Carbon::today()->startOfWeek();
                $endDate = Carbon::today()->endOfWeek();
                $filterLabel = 'This Week (' . $startDate->format('d M') . ' - ' . $endDate->format('d M Y') . ')';
                break;
            case 'this_month':
                $startDate = Carbon::today()->startOfMonth();
                $endDate = Carbon::today()->endOfMonth();
                $filterLabel = 'This Month (' . $startDate->format('F Y') . ')';
                break;
            case 'last_month':
                $startDate = Carbon::today()->subMonth()->startOfMonth();
                $endDate = Carbon::today()->subMonth()->endOfMonth();
                $filterLabel = 'Last Month (' . $startDate->format('F Y') . ')';
                break;
            case 'all':
                $startDate = Carbon::parse('2020-01-01')->startOfDay();
                $endDate = Carbon::today()->endOfDay();
                $filterLabel = 'All Time History';
                break;
            case 'custom':
                $s = $request->input('start_date');
                $e = $request->input('end_date');
                $startDate = $s ? Carbon::parse($s)->startOfDay() : Carbon::today()->startOfDay();
                $endDate = $e ? Carbon::parse($e)->endOfDay() : Carbon::today()->endOfDay();
                $filterLabel = $startDate->format('d M Y') . ' to ' . $endDate->format('d M Y');
                break;
            case 'today':
            default:
                $filterType = 'today';
                $startDate = Carbon::today()->startOfDay();
                $endDate = Carbon::today()->endOfDay();
                $filterLabel = 'Today (' . $startDate->format('d M Y') . ')';
                break;
        }

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        // ==========================================
        // 2. FRONT OFFICE FINANCIAL DATA
        // ==========================================
        $paymentsQuery = Payment::with(['booking.guest.title', 'booking.room', 'paymentMode'])
            ->where(function ($q) use ($startDateStr, $endDateStr, $startDate, $endDate) {
                $q->whereBetween('payment_date', [$startDateStr, $endDateStr])
                  ->orWhere(function ($sub) use ($startDate, $endDate) {
                      $sub->whereNull('payment_date')
                          ->whereBetween('created_at', [$startDate, $endDate]);
                  });
            });

        if ($search) {
            $paymentsQuery->where(function ($q) use ($search) {
                $q->whereHas('booking.guest', function ($g) use ($search) {
                    $g->where('guest_name', 'like', "%{$search}%")
                      ->orWhere('mobile', 'like', "%{$search}%");
                })
                ->orWhereHas('booking', function ($b) use ($search) {
                    $b->where('reserve_id', 'like', "%{$search}%")
                      ->orWhere('primary_booking_id', 'like', "%{$search}%")
                      ->orWhere('new_company_name', 'like', "%{$search}%")
                      ->orWhere('company_name', 'like', "%{$search}%")
                      ->orWhereHas('company', function ($c) use ($search) {
                          $c->where('name', 'like', "%{$search}%");
                      });
                });
            });
        }

        $foPayments = $paymentsQuery->orderBy('id', 'desc')->get();

        $foTotalPayments = (float)$foPayments->sum('amount');
        $foAdvance = (float)$foPayments->where('payment_type', 'Advance')->sum('amount');
        $foSettlement = (float)$foPayments->where('payment_type', 'Settlement')->sum('amount');
        $foRunning = (float)$foPayments->whereNotIn('payment_type', ['Advance', 'Settlement'])->sum('amount');

        $foCash = 0; $foUpi = 0; $foCard = 0; $foBank = 0; $foOther = 0;
        foreach ($foPayments as $p) {
            $m = strtolower($p->paymentMode?->name ?? '');
            $amt = (float)$p->amount;
            if (str_contains($m, 'cash')) $foCash += $amt;
            elseif (str_contains($m, 'upi') || str_contains($m, 'gpay') || str_contains($m, 'phonepe') || str_contains($m, 'paytm')) $foUpi += $amt;
            elseif (str_contains($m, 'card') || str_contains($m, 'pos')) $foCard += $amt;
            elseif (str_contains($m, 'bank') || str_contains($m, 'neft') || str_contains($m, 'rtgs')) $foBank += $amt;
            else $foOther += $amt;
        }

        // Active / relevant bookings for the date window
        $bookingsQuery = Booking::with([
            'guest.title',
            'company',
            'registrationType',
            'room.categoryRelation',
            'room.floorRelation',
            'plan',
            'payments.paymentMode',
            'settlements.paymentMode',
            'additionalBookings.guest.title',
            'additionalBookings.room.categoryRelation',
        ])
        ->where(function ($q) use ($startDateStr, $endDateStr) {
            $q->whereBetween('reserve_date', [$startDateStr, $endDateStr])
              ->orWhereBetween('checkin_date', [$startDateStr, $endDateStr])
              ->orWhereBetween('checkout_date', [$startDateStr, $endDateStr])
              ->orWhere(function ($sub) use ($startDateStr, $endDateStr) {
                  $sub->where('reserve_date', '<=', $startDateStr)
                      ->where('checkout_date', '>=', $endDateStr);
              });
        })
        ->whereNotIn('status', ['Cancelled']);

        if ($search) {
            $bookingsQuery->where(function ($q) use ($search) {
                $q->where('reserve_id', 'like', "%{$search}%")
                  ->orWhere('primary_booking_id', 'like', "%{$search}%")
                  ->orWhereHas('guest', function ($g) use ($search) {
                      $g->where('guest_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                  })
                  ->orWhereHas('room', function ($r) use ($search) {
                      $r->where('room_number', 'like', "%{$search}%");
                  })
                  ->orWhere('new_company_name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhereHas('company', function ($c) use ($search) {
                      $c->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $allBookings = $bookingsQuery->orderBy('id', 'desc')->get();

        $foBookingsLedger = [];
        $foTotalRoomTariffs = 0;
        $foTotalExtraCharged = 0;
        $foTotalExtraPaid = 0;
        $foTotalGrossBill = 0;
        $foTotalPaidOverall = 0;
        $foTotalReceivables = 0;

        foreach ($allBookings as $b) {
            $rNum = $b->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($b->room->room_number))) : 'Unassigned';
            $pName = ($b->guest?->title?->name ? $b->guest->title->name . ' ' : '') . ($b->guest?->guest_name ?? 'Guest');
            $pPhone = $b->guest?->mobile ?: ($b->guest?->mobile_no ?: '-');

            $allResBookingIds = collect([$b->id])->concat($b->additionalBookings?->pluck('id') ?? collect())->filter()->all();

            $roomBill = ($b->payable_amount !== null && ((float)$b->payable_amount > 0 || (float)$b->discount_amount > 0 || in_array(strtolower((string)$b->status), ['settlement done', 'checked out'])))
                ? (float)$b->payable_amount
                : (float)$b->total_amount;

            // Associated room service orders
            $rsOrders = RoomServiceOrder::with('items')
                ->whereIn('booking_id', $allResBookingIds)
                ->where('order_status', '!=', 'Cancelled')
                ->get();

            $rsFolioCharged = (float)$rsOrders->whereIn('payment_status', ['Charged to Room Folio', 'Settled in Folio'])->sum('total_amount');
            $faSummary = FoodAdvanceService::calculateSummary($b, $allResBookingIds, $rsOrders);
            $effectiveExtra = $faSummary['has_food_advance'] ? $faSummary['excess_total'] : $rsFolioCharged;
            $unusedAdvanceCredit = $faSummary['has_food_advance'] ? $faSummary['unused_advance'] : 0.00;
            $uniDiscAmt = (float)($b->universal_discount_amount ?? 0);

            $rsPaidDirect = (float)$rsOrders->whereNotIn('payment_status', ['Charged to Room Folio', 'Settled in Folio'])->sum('total_amount');
            $rsOrdersCount = $rsOrders->count();

            $extraOrdersDetailed = [];
            foreach ($rsOrders as $rso) {
                $orderItems = [];
                foreach ($rso->items as $it) {
                    $orderItems[] = "{$it->quantity}x {$it->item_name}";
                }
                $extraOrdersDetailed[] = [
                    'order_number' => $rso->order_number,
                    'total_amount' => (float)$rso->total_amount,
                    'is_paid' => !in_array($rso->payment_status, ['Charged to Room Folio']),
                    'payment_status' => $rso->payment_status,
                    'items_summary' => implode(', ', $orderItems),
                    'table_number' => $rso->table_number ?: null,
                    'date_short' => $rso->created_at ? $rso->created_at->format('d M') : '',
                ];
            }

            $grandBill = max(0, round($roomBill + $effectiveExtra - $unusedAdvanceCredit - $uniDiscAmt, 2));

            $paid = (float)Payment::whereIn('booking_id', $allResBookingIds)->sum('amount');
            if ($paid <= 0 && (float)$b->advance_amount > 0) {
                $paid = (float)$b->advance_amount;
            }

            $rem = max(0, round($grandBill - $paid, 2));
            if (strtolower((string)$b->status) === 'settlement done' && $rem <= 1.0) {
                $rem = 0.0;
            }

            $foTotalRoomTariffs += $roomBill;
            $foTotalExtraCharged += $effectiveExtra;
            $foTotalExtraPaid += $rsPaidDirect;
            $foTotalGrossBill += $grandBill;
            $foTotalPaidOverall += $paid;
            $foTotalReceivables += $rem;

            $compName = $b->company?->name ?? ($b->new_company_name ?? ($b->company_name ?? null));
            $regTypeName = strtolower((string)($b->registrationType?->name ?? ''));
            $isCompanyBooking = !empty($b->company_id) || !empty($b->new_company_name) || str_contains($regTypeName, 'company') || str_contains($regTypeName, 'corporate');

            $foModes = collect($b->settlements ?? [])->pluck('paymentMode.name')
                ->concat(collect($b->payments ?? [])->pluck('paymentMode.name'))
                ->filter()
                ->unique()
                ->values()
                ->all();
            if (empty($foModes) && $paid > 0) {
                $foModes = Payment::whereIn('booking_id', $allResBookingIds)
                    ->with('paymentMode')
                    ->get()
                    ->pluck('paymentMode.name')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }
            $foPaymentMode = !empty($foModes) ? implode(', ', $foModes) : ($rem <= 0.01 ? 'Paid' : 'Pending');

            $foBookingsLedger[] = [
                'id' => $b->id,
                'booking_number' => $b->reserve_id ?: ('RES-' . $b->id),
                'folio_number' => $b->settle_number ?: ($b->folio_number ?: ($b->primary_booking_id ?: '#BK-' . $b->id)),
                'guest_name' => $pName,
                'mobile' => $pPhone,
                'company_name' => $compName ?: '-',
                'is_company' => $isCompanyBooking,
                'room_number' => $rNum,
                'category' => $b->room?->categoryRelation?->name ?? 'Standard',
                'checkin_date' => $b->reserve_date ? Carbon::parse($b->reserve_date)->format('d M Y') : '-',
                'checkout_date' => $b->checkout_date ? Carbon::parse($b->checkout_date)->format('d M Y') : '-',
                'status' => $b->status ?: 'Confirmed',
                'payment_mode' => $foPaymentMode,
                'room_charges' => $roomBill,
                'extra_charged' => $effectiveExtra,
                'unused_food_advance_credit' => $unusedAdvanceCredit,
                'food_advance' => $faSummary,
                'extra_paid_direct' => $rsPaidDirect,
                'extra_orders_count' => $rsOrdersCount,
                'extra_orders_detailed' => $extraOrdersDetailed,
                'total_bill' => $grandBill,
                'paid_amount' => $paid,
                'remaining_amount' => $rem,
                'is_settled' => ($rem <= 0.01),
                'created_at' => $b->created_at ? $b->created_at->format('d M Y, h:i A') : '-',
            ];
        }

        // ==========================================
        // 3. POS & RESTAURANT SALES FINANCIAL DATA
        // ==========================================
        $posQuery = PosOrder::with(['items', 'room', 'booking.guest', 'booking.payments.paymentMode', 'booking.settlements.paymentMode', 'roomServiceOrder'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('is_kot', false)
            ->where('status', '!=', 'Cancelled');

        if ($search) {
            $posQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('room_number', 'like', "%{$search}%")
                  ->orWhere('table_number', 'like', "%{$search}%");
            });
        }

        $posOrders = $posQuery->orderBy('id', 'desc')->get();

        $posGrossSales = (float)$posOrders->sum('total_amount');
        $posSubtotal = (float)$posOrders->sum('subtotal');
        $posTaxCollected = (float)$posOrders->sum('tax_amount');

        $posCashSales = (float)$posOrders->filter(fn($po) => in_array(strtolower((string)$po->billing_type), ['cash paid', 'cash'], true))->sum('total_amount');
        $posUpiSales = (float)$posOrders->filter(function ($po) {
            $bt = strtolower((string)$po->billing_type);
            $ps = strtolower((string)$po->payment_status);
            return $bt !== '' && !in_array($bt, ['cash paid', 'cash', 'charged to room folio', 'pending settlement'], true) && $ps !== 'pending';
        })->sum('total_amount');
        $posFolioCharged = (float)$posOrders->where('billing_type', 'Charged to Room Folio')->sum('total_amount');
        $posDirectSales = round($posCashSales + $posUpiSales, 2);

        $posRoomDiningSales = (float)$posOrders->where('order_type', 'Room Dining')->sum('total_amount');
        $posTableDineInSales = (float)$posOrders->where('order_type', 'Table Dine-in')->sum('total_amount');
        $posTakeawaySales = (float)$posOrders->where('order_type', 'Takeaway')->sum('total_amount');

        $posOrdersList = $posOrders->map(function ($po) {
            $itemsSummary = $po->items->map(fn($it) => "{$it->quantity}x {$it->item_name}")->implode(', ');
            $totalPlates = (int)$po->items->sum('quantity');

            $psLower = strtolower((string)($po->payment_status ?? ''));
            $btLower = strtolower((string)($po->billing_type ?? ''));
            $rsPayStatus = strtolower((string)($po->roomServiceOrder?->payment_status ?? ''));
            $bkStatus = strtolower((string)($po->booking?->status ?? ''));
            $bkBal = (float)($po->booking?->balance ?? 0);

            if (in_array($psLower, ['paid', 'settled', 'paid direct', 'settled in folio']) || $rsPayStatus === 'settled in folio') {
                $isPosSettled = true;
            } elseif (in_array($btLower, ['cash paid', 'digital upi / card paid']) && $psLower !== 'pending') {
                $isPosSettled = true;
            } elseif (in_array($psLower, ['charged to room folio', 'transferred to room', 'transferred to rf']) || $btLower === 'charged to room folio') {
                $isPosSettled = ($rsPayStatus === 'settled in folio') || ($bkStatus === 'settlement done') || ($bkStatus === 'checked out' && $bkBal <= 0.01);
            } else {
                $isPosSettled = false;
            }

            $effectivePayStatus = $po->payment_status;
            if ($isPosSettled && in_array($psLower, ['charged to room folio', 'transferred to room', 'transferred to rf'])) {
                $effectivePayStatus = 'Settled in Folio';
            }

            $isRmfOrder = str_ends_with(strtoupper((string)$po->order_number), '/RMF')
                || strtolower((string)($po->order_type ?? '')) === 'room dining';
            $posCategory = $isRmfOrder ? 'RMF' : 'RF';

            if ($btLower === 'cash paid' || $btLower === 'cash') {
                $posPaymentMode = 'Cash';
            } elseif ($btLower === 'digital upi / card paid') {
                $posPaymentMode = 'UPI / Card';
            } elseif ($btLower === 'upi / online') {
                $posPaymentMode = 'UPI / Online';
            } elseif ($btLower === 'card paid') {
                $posPaymentMode = 'Card';
            } elseif (in_array($psLower, ['charged to room folio', 'transferred to room', 'transferred to rf']) || $btLower === 'charged to room folio') {
                $folioModes = collect($po->booking?->settlements ?? [])->pluck('paymentMode.name')
                    ->concat(collect($po->booking?->payments ?? [])->pluck('paymentMode.name'))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                if (!empty($folioModes) && $isPosSettled) {
                    $posPaymentMode = 'Room Folio (' . implode(', ', $folioModes) . ')';
                } elseif ($isPosSettled) {
                    $posPaymentMode = 'Room Folio (Settled)';
                } else {
                    $posPaymentMode = 'Room Folio (Pending)';
                }
            } else {
                $posPaymentMode = $po->billing_type ?: ($effectivePayStatus ?: '-');
            }

            return [
                'id' => $po->id,
                'order_number' => $po->order_number,
                'pos_category' => $posCategory,
                'order_type' => $po->order_type,
                'table_number' => $po->table_number ?: '-',
                'room_number' => $po->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($po->room_number))) : '-',
                'customer_name' => $po->customer_name ?: 'Walk-in Guest',
                'customer_phone' => $po->customer_phone ?: '-',
                'subtotal' => (float)$po->subtotal,
                'tax_amount' => (float)$po->tax_amount,
                'total_amount' => (float)$po->total_amount,
                'billing_type' => $po->billing_type,
                'payment_mode' => $posPaymentMode,
                'payment_status' => $effectivePayStatus,
                'is_settled' => $isPosSettled,
                'status' => $po->status,
                'special_instructions' => $po->special_instructions,
                'total_plates' => $totalPlates,
                'items_summary' => $itemsSummary,
                'created_at' => $po->created_at ? $po->created_at->format('d M Y, h:i A') : '-',
            ];
        })->values()->all();

        // ==========================================
        // 4. STORES & PROCUREMENT (EXPENSES) DATA
        // ==========================================
        $storesQuery = StoreMovement::with(['posItem', 'item'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($search) {
            $storesQuery->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%")
                  ->orWhere('issued_to_department', 'like', "%{$search}%")
                  ->orWhereHas('posItem', function ($it) use ($search) {
                      $it->where('name', 'like', "%{$search}%")
                         ->orWhere('category', 'like', "%{$search}%")
                         ->orWhere('ingredient_name', 'like', "%{$search}%");
                  });
            });
        }

        $storeMovements = $storesQuery->orderBy('id', 'desc')->get();

        $inwardMovements = $storeMovements->where('type', 'IN');
        $outwardMovements = $storeMovements->where('type', 'OUT');

        $storeTotalPurchases = (float)$inwardMovements->sum('total_cost');
        $storeTotalPlatesInward = (int)$inwardMovements->sum('quantity');
        $storeTotalPlatesOutward = (int)$outwardMovements->sum('quantity');
        $storeInwardCount = $inwardMovements->count();
        $storeOutwardCount = $outwardMovements->count();

        $storeMovementsList = $storeMovements->map(function ($sm) {
            $dishName = $sm->posItem?->name ?? ($sm->item?->name ?? 'Kitchen Ingredient');
            $dishCat = $sm->posItem?->category ?? ($sm->item?->category ?? 'General Kitchen');
            $unit = $sm->posItem?->raw_stock_unit ?? 'Unit';

            return [
                'id' => $sm->id,
                'type' => $sm->type, // IN or OUT
                'item_name' => $dishName,
                'category' => $dishCat,
                'quantity' => (int)$sm->quantity,
                'unit_cost' => $sm->unit_cost ? (float)$sm->unit_cost : null,
                'total_cost' => $sm->total_cost ? (float)$sm->total_cost : null,
                'reference_no' => $sm->reference_no ?: '-',
                'department' => $sm->issued_to_department ?: 'Kitchen Store',
                'remarks' => $sm->remarks ?: '-',
                'performed_by' => $sm->performed_by ?: 'Kitchen Store Keeper',
                'created_at' => $sm->created_at ? $sm->created_at->format('d M Y, h:i A') : '-',
            ];
        })->values()->all();

        // ==========================================
        // 4B. BANQUET & HALL BOOKINGS FINANCIAL DATA
        // ==========================================
        $banquetBookingsQuery = BanquateHallBooking::with(['hall', 'menuItems', 'payments'])
            ->where(function ($q) use ($startDateStr, $endDateStr, $startDate, $endDate) {
                $q->whereBetween('booking_date', [$startDateStr, $endDateStr])
                  ->orWhereBetween('created_at', [$startDate, $endDate])
                  ->orWhereBetween('checked_out_at', [$startDate, $endDate]);
            });
        if ($search) {
            $banquetBookingsQuery->where(function ($q) use ($search) {
                $q->where('booking_number', 'like', "%{$search}%")
                  ->orWhere('invoice_number', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('guest_phone', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%");
            });
        }
        $banquetBookingsRaw = $banquetBookingsQuery->orderByDesc('id')->get();

        $banquetPaymentsQuery = BanquateBookingPayment::with(['booking.hall'])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('paid_at', [$startDate, $endDate])
                  ->orWhere(function ($sub) use ($startDate, $endDate) {
                      $sub->whereNull('paid_at')->whereBetween('created_at', [$startDate, $endDate]);
                  });
            });
        if ($search) {
            $banquetPaymentsQuery->whereHas('booking', function ($q) use ($search) {
                $q->where('booking_number', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%");
            });
        }
        $banquetPayments = $banquetPaymentsQuery->orderByDesc('id')->get();

        $banquetPaymentsTotal = round((float)$banquetPayments->sum('amount'), 2);
        $banquetCash = 0; $banquetUpi = 0; $banquetCard = 0; $banquetBank = 0; $banquetOther = 0;
        foreach ($banquetPayments as $bp) {
            $m = strtolower((string)($bp->payment_mode ?? ''));
            $amt = (float)$bp->amount;
            if (str_contains($m, 'cash')) $banquetCash += $amt;
            elseif (str_contains($m, 'upi') || str_contains($m, 'gpay') || str_contains($m, 'phonepe') || str_contains($m, 'paytm') || str_contains($m, 'qr')) $banquetUpi += $amt;
            elseif (str_contains($m, 'card') || str_contains($m, 'pos')) $banquetCard += $amt;
            elseif (str_contains($m, 'bank') || str_contains($m, 'neft') || str_contains($m, 'rtgs')) $banquetBank += $amt;
            else $banquetOther += $amt;
        }

        $banquetList = $banquetBookingsRaw->map(function ($b) {
            $menuTot = round((float)$b->menuItems->sum('total_amount'), 2);
            $discAmt = round((float)($b->discount_amount ?? 0), 2);
            $grandTot = max(0, round((float)$b->hall_total + $menuTot - $discAmt, 2));
            $paidAmt = round((float)$b->paid_amount, 2);
            $dueAmt = max(0, round($grandTot - $paidAmt, 2));
            $isSettled = ($b->status === 'Checked Out') || $dueAmt <= 0.01;
            return [
                'id' => $b->id,
                'booking_number' => $b->booking_number,
                'invoice_number' => $b->invoice_number ?: '-',
                'hall_name' => $b->hall?->name ?: '-',
                'guest_name' => $b->guest_name,
                'guest_phone' => $b->guest_phone ?: '-',
                'company_name' => $b->company_name ?: '-',
                'is_company' => !empty($b->company_name),
                'hall_total' => round((float)$b->hall_total, 2),
                'menu_total' => $menuTot,
                'discount_amount' => $discAmt,
                'total_bill' => $grandTot,
                'paid_amount' => $paidAmt,
                'remaining_amount' => $dueAmt,
                'is_settled' => $isSettled,
                'status' => $b->status,
                'created_at' => $b->booking_date ? $b->booking_date->format('d M Y') : ($b->created_at ? $b->created_at->format('d M Y') : '-'),
            ];
        })->values()->all();

        $banquetGrossTotal = round((float)collect($banquetList)->sum('total_bill'), 2);
        $banquetPaidTotal = round((float)collect($banquetList)->sum('paid_amount'), 2);
        $banquetDueTotal = round((float)collect($banquetList)->sum('remaining_amount'), 2);

        // ==========================================
        // 5. CONSOLIDATED FINANCIAL P&L & CASH FLOW
        // ==========================================
        // Total Direct Inflow Realized in Cash & Bank (Front Office payments + POS direct payments + Banquet payments)
        $totalRealizedCollections = round($foTotalPayments + $posDirectSales + $banquetPaymentsTotal, 2);

        // Total Gross Billings (Room Tariffs + Folio Extras + POS All Orders + Banquet Gross)
        $totalGrossRevenue = round($foTotalRoomTariffs + $posGrossSales + $banquetGrossTotal, 2);

        // Total Direct Procurement Expenses (Store IN Purchases)
        $totalOperatingExpenses = round($storeTotalPurchases, 2);

        // Net Operating Balance (Net Cash Surplus / Margin)
        $netOperatingPosition = round($totalRealizedCollections - $totalOperatingExpenses, 2);

        // Consolidated Payment Mode Totals
        $consolidatedCash = round($foCash + $posCashSales + $banquetCash, 2);
        $consolidatedUpi = round($foUpi + $posUpiSales + $banquetUpi, 2);
        $consolidatedCard = round($foCard + $banquetCard, 2);
        $consolidatedBank = round($foBank + $banquetBank, 2);
        $consolidatedOther = round($foOther + $banquetOther, 2);

        // Unified Transaction Receipts List (For Payment Audit Trail)
        $unifiedReceipts = [];

        foreach ($foPayments as $p) {
            $unifiedReceipts[] = [
                'type' => 'Front Office',
                'ref_no' => $p->booking ? ($p->booking->reserve_id ?: '#BK-' . $p->booking->id) : '#PAY-' . $p->id,
                'party' => $p->booking?->guest?->guest_name ? (($p->booking->guest->title?->name ? $p->booking->guest->title->name . ' ' : '') . $p->booking->guest->guest_name) : 'Guest',
                'mode' => $p->paymentMode?->name ?? 'Cash',
                'category' => $p->payment_type ?: 'Room Tariff / Settle',
                'amount' => (float)$p->amount,
                'is_inflow' => true,
                'date_time' => $p->created_at ? $p->created_at->format('d M Y, h:i A') : '-',
                'timestamp' => $p->created_at ? $p->created_at->timestamp : 0,
            ];
        }

        foreach ($posOrders->filter(fn($po) => !in_array($po->billing_type, ['Charged to Room Folio', 'Pending Settlement'], true) && strtolower((string)$po->payment_status) !== 'pending') as $po) {
            $unifiedReceipts[] = [
                'type' => 'POS Sales',
                'ref_no' => $po->order_number,
                'party' => $po->customer_name ?: 'Takeaway / Walk-in Customer',
                'mode' => in_array(strtolower((string)$po->billing_type), ['cash paid', 'cash'], true)
                    ? 'Cash'
                    : ($po->billing_type === 'Digital UPI / Card Paid' ? 'UPI / Card' : ($po->billing_type ?: 'Paid')),
                'category' => $po->order_type . ' Dining',
                'amount' => (float)$po->total_amount,
                'is_inflow' => true,
                'date_time' => $po->created_at ? $po->created_at->format('d M Y, h:i A') : '-',
                'timestamp' => $po->created_at ? $po->created_at->timestamp : 0,
            ];
        }

        foreach ($inwardMovements as $im) {
            if ($im->total_cost > 0) {
                $unifiedReceipts[] = [
                    'type' => 'Store Purchase',
                    'ref_no' => $im->reference_no ?: 'INW-' . $im->id,
                    'party' => $im->posItem?->name ?: 'Kitchen Raw Material',
                    'mode' => 'Procurement Expense',
                    'category' => 'Kitchen Raw Inward',
                    'amount' => (float)$im->total_cost,
                    'is_inflow' => false,
                    'date_time' => $im->created_at ? $im->created_at->format('d M Y, h:i A') : '-',
                    'timestamp' => $im->created_at ? $im->created_at->timestamp : 0,
                ];
            }
        }

        foreach ($banquetPayments as $bp) {
            $dt = $bp->paid_at ?: $bp->created_at;
            $unifiedReceipts[] = [
                'type' => 'Banquet',
                'ref_no' => $bp->receipt_number ?: ($bp->booking?->booking_number ?? '#BNQ-' . $bp->id),
                'party' => $bp->booking?->guest_name ? ($bp->booking->guest_name . ' (' . ($bp->booking->hall?->name ?? 'Hall') . ')') : 'Banquet Guest',
                'mode' => $bp->payment_mode ?: 'Cash',
                'category' => 'Banquet ' . ($bp->payment_type ?: 'Advance'),
                'amount' => (float)$bp->amount,
                'is_inflow' => true,
                'date_time' => $dt ? $dt->format('d M Y, h:i A') : '-',
                'timestamp' => $dt ? $dt->timestamp : 0,
            ];
        }

        // Sort unified receipts by timestamp descending
        usort($unifiedReceipts, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        // ==========================================
        // 6. STRICTLY SEPARATED SETTLED / UNSETTLED LISTS
        //    (No mixing of Settled vs Unsettled, or Front Office vs POS vs Company)
        // ==========================================
        $foSettledList = array_values(array_filter($foBookingsLedger, fn($r) => !empty($r['is_settled']) || (float)($r['remaining_amount'] ?? 0) <= 0.01));
        $foUnsettledList = array_values(array_filter($foBookingsLedger, fn($r) => empty($r['is_settled']) && (float)($r['remaining_amount'] ?? 0) > 0.01));

        $posSettledList = array_values(array_filter($posOrdersList, fn($o) => !empty($o['is_settled'])));
        $posUnsettledList = array_values(array_filter($posOrdersList, fn($o) => empty($o['is_settled'])));

        $posRfOrdersList = array_values(array_filter($posOrdersList, fn($o) => ($o['pos_category'] ?? 'RF') === 'RF'));
        $posRmfOrdersList = array_values(array_filter($posOrdersList, fn($o) => ($o['pos_category'] ?? 'RF') === 'RMF'));

        $posRfGrossSales = round((float)collect($posRfOrdersList)->sum('total_amount'), 2);
        $posRfDirectSales = round((float)collect($posRfOrdersList)->whereIn('billing_type', ['Cash Paid', 'Digital UPI / Card Paid', 'UPI / Online', 'Card Paid'])->sum('total_amount'), 2);
        $posRfFolioCharged = round((float)collect($posRfOrdersList)->where('billing_type', 'Charged to Room Folio')->sum('total_amount'), 2);

        $posRmfGrossSales = round((float)collect($posRmfOrdersList)->sum('total_amount'), 2);
        $posRmfDirectSales = round((float)collect($posRmfOrdersList)->whereIn('billing_type', ['Cash Paid', 'Digital UPI / Card Paid', 'UPI / Online', 'Card Paid'])->sum('total_amount'), 2);
        $posRmfFolioCharged = round((float)collect($posRmfOrdersList)->where('billing_type', 'Charged to Room Folio')->sum('total_amount'), 2);

        $companySettledList = array_values(array_filter($foSettledList, fn($r) => !empty($r['is_company'])));
        $companyUnsettledList = array_values(array_filter($foUnsettledList, fn($r) => !empty($r['is_company'])));

        $companyFilterOptions = collect($companySettledList)
            ->concat($companyUnsettledList)
            ->pluck('company_name')
            ->concat(Company::orderBy('name')->pluck('name'))
            ->filter(fn($c) => !empty($c) && $c !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($companyFilter !== '') {
            $cfLower = mb_strtolower($companyFilter);
            $matchComp = fn($r) => str_contains(mb_strtolower((string)($r['company_name'] ?? '')), $cfLower)
                || str_contains(mb_strtolower((string)($r['guest_name'] ?? '')), $cfLower)
                || str_contains(mb_strtolower((string)($r['booking_number'] ?? '')), $cfLower);
            $foBookingsLedger = array_values(array_filter($foBookingsLedger, $matchComp));
            $foSettledList = array_values(array_filter($foSettledList, $matchComp));
            $foUnsettledList = array_values(array_filter($foUnsettledList, $matchComp));
            $companySettledList = array_values(array_filter($companySettledList, $matchComp));
            $companyUnsettledList = array_values(array_filter($companyUnsettledList, $matchComp));

            $foTotalGrossBill = round((float)collect($foBookingsLedger)->sum('total_bill'), 2);
            $foTotalPaidOverall = round((float)collect($foBookingsLedger)->sum('paid_amount'), 2);
            $foTotalReceivables = round((float)collect($foBookingsLedger)->sum('remaining_amount'), 2);
            $foTotalRoomTariffs = round((float)collect($foBookingsLedger)->sum('room_charges'), 2);
            $foTotalExtraCharged = round((float)collect($foBookingsLedger)->sum('extra_charged'), 2);

            $matchPosComp = fn($r) => str_contains(mb_strtolower((string)($r['customer_name'] ?? '')), $cfLower)
                || str_contains(mb_strtolower((string)($r['company_name'] ?? '')), $cfLower);
            $posOrdersList = array_values(array_filter($posOrdersList, $matchPosComp));
            $posRfOrdersList = array_values(array_filter($posRfOrdersList, $matchPosComp));
            $posRmfOrdersList = array_values(array_filter($posRmfOrdersList, $matchPosComp));
            $posSettledList = array_values(array_filter($posSettledList, $matchPosComp));
            $posUnsettledList = array_values(array_filter($posUnsettledList, $matchPosComp));
            $posGrossSales = round((float)collect($posOrdersList)->sum('total_amount'), 2);
            $posRfGrossSales = round((float)collect($posRfOrdersList)->sum('total_amount'), 2);
            $posRmfGrossSales = round((float)collect($posRmfOrdersList)->sum('total_amount'), 2);

            $banquetList = array_values(array_filter($banquetList, $matchComp));
            $banquetGrossTotal = round((float)collect($banquetList)->sum('total_bill'), 2);
            $banquetPaidTotal = round((float)collect($banquetList)->sum('paid_amount'), 2);
            $banquetDueTotal = round((float)collect($banquetList)->sum('remaining_amount'), 2);
        }

        $banquetSettledList = array_values(array_filter($banquetList, fn($b) => !empty($b['is_settled'])));
        $banquetUnsettledList = array_values(array_filter($banquetList, fn($b) => empty($b['is_settled'])));

        $settledFoTotalAmt = round((float)collect($foSettledList)->sum('paid_amount'), 2);
        $settledPosTotalAmt = round((float)collect($posSettledList)->sum('total_amount'), 2);
        $settledBanquetTotalAmt = round((float)collect($banquetSettledList)->sum('paid_amount'), 2);
        // For summary card total, avoid double-counting POS orders already settled inside Front Office folios
        $posDirectSettledAmt = round((float)collect($posSettledList)->filter(fn($o) => strtolower((string)($o['payment_status'] ?? '')) !== 'settled in folio')->sum('total_amount'), 2);
        $settledTotalAmt = round($settledFoTotalAmt + $posDirectSettledAmt + $settledBanquetTotalAmt, 2);
        $settledTotalCount = count($foSettledList) + count($posSettledList) + count($banquetSettledList);

        $unsettledFoDueAmt = round((float)collect($foUnsettledList)->sum('remaining_amount'), 2);
        $unsettledPosDueAmt = round((float)collect($posUnsettledList)->sum('total_amount'), 2);
        $unsettledBanquetDueAmt = round((float)collect($banquetUnsettledList)->sum('remaining_amount'), 2);
        $posStandaloneUnsettledAmt = round((float)collect($posUnsettledList)->filter(fn($o) => !in_array(strtolower((string)($o['payment_status'] ?? '')), ['charged to room folio', 'transferred to room', 'transferred to rf']))->sum('total_amount'), 2);
        $unsettledTotalAmt = round($unsettledFoDueAmt + $posStandaloneUnsettledAmt + $unsettledBanquetDueAmt, 2);
        $unsettledTotalCount = count($foUnsettledList) + count($posUnsettledList) + count($banquetUnsettledList);

        $companySettledTotalAmt = round((float)collect($companySettledList)->sum('paid_amount'), 2);
        $companyUnsettledDueAmt = round((float)collect($companyUnsettledList)->sum('remaining_amount'), 2);

        $companyDetailsMap = Company::all()->mapWithKeys(function ($c) {
            return [strtolower(trim((string)$c->name)) => [
                'id' => $c->id,
                'name' => $c->name,
                'gstin' => $c->gstin ?: 'N/A',
                'address' => $c->address ?: 'N/A',
                'phone' => $c->phone ?: 'N/A',
            ]];
        })->all();

        // Precompute Monthly Settled vs Unsettled Grouped Bar Chart datasets for each KPI tab
        $chartYear = $endDate->year;
        $chartMonthKeys = [];
        $chartMonthLabels = [];
        for ($m = 1; $m <= 12; $m++) {
            $dt = \Carbon\Carbon::create($chartYear, $m, 1);
            $chartMonthKeys[] = $dt->format('Y-m');
            $chartMonthLabels[] = $dt->format('M-y');
        }

        $resolveMonthKey = function ($createdAtStr) {
            if (!$createdAtStr || $createdAtStr === '-') {
                return null;
            }
            try {
                return \Carbon\Carbon::parse($createdAtStr)->format('Y-m');
            } catch (\Throwable $e) {
                return null;
            }
        };

        $buildMonthlySeries = function (array $rows, callable $valExtractor, ?callable $filterFn = null) use ($chartMonthKeys, $resolveMonthKey) {
            $buckets = array_fill_keys($chartMonthKeys, 0.0);
            foreach ($rows as $row) {
                if ($filterFn && !$filterFn($row)) {
                    continue;
                }
                $mk = $resolveMonthKey($row['created_at'] ?? null);
                if ($mk !== null && isset($buckets[$mk])) {
                    $buckets[$mk] += (float)$valExtractor($row);
                }
            }
            return array_values(array_map(fn($v) => round($v, 2), $buckets));
        };

        $companySuffix = $companyFilter ? " ({$companyFilter})" : '';

        $chartDatasets = [
            'tab-frontoffice' => [
                'title' => "Front Office — Monthly Settled vs Unsettled ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'Settled (Paid)',
                        'color' => '#059669',
                        'data' => $buildMonthlySeries($foBookingsLedger, fn($r) => $r['paid_amount'] ?? 0),
                    ],
                    [
                        'name' => 'Unsettled (Due)',
                        'color' => '#e11d48',
                        'data' => $buildMonthlySeries($foBookingsLedger, fn($r) => $r['remaining_amount'] ?? 0),
                    ],
                ],
            ],
            'tab-pos' => [
                'title' => "POS Sales — Monthly Settled vs Unsettled ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'Settled',
                        'color' => '#0891b2',
                        'data' => $buildMonthlySeries($posOrdersList, fn($o) => $o['total_amount'] ?? 0, fn($o) => !empty($o['is_settled'])),
                    ],
                    [
                        'name' => 'Unsettled',
                        'color' => '#f59e0b',
                        'data' => $buildMonthlySeries($posOrdersList, fn($o) => $o['total_amount'] ?? 0, fn($o) => empty($o['is_settled'])),
                    ],
                ],
            ],
            'tab-stores' => [
                'title' => "Store Stock — Monthly Inward vs Consumed ({$chartYear})",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'Inward (Purchase)',
                        'color' => '#10b981',
                        'data' => $buildMonthlySeries($storeMovementsList, fn($m) => $m['total_cost'] ?? 0, fn($m) => ($m['type'] ?? '') === 'IN'),
                    ],
                    [
                        'name' => 'Consumed (Out)',
                        'color' => '#d97706',
                        'data' => $buildMonthlySeries($storeMovementsList, fn($m) => $m['total_cost'] ?? 0, fn($m) => ($m['type'] ?? '') !== 'IN'),
                    ],
                ],
            ],
            'tab-banquet' => [
                'title' => "Banquet & Halls — Monthly Settled vs Unsettled ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'Paid (Banquet)',
                        'color' => '#4f46e5',
                        'data' => $buildMonthlySeries($banquetList, fn($b) => $b['paid_amount'] ?? 0),
                    ],
                    [
                        'name' => 'Unsettled Due',
                        'color' => '#e11d48',
                        'data' => $buildMonthlySeries($banquetList, fn($b) => $b['remaining_amount'] ?? 0),
                    ],
                ],
            ],
            'tab-settled' => [
                'title' => "Settled Bills — Monthly FO vs POS Settled ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'FO Settled',
                        'color' => '#059669',
                        'data' => $buildMonthlySeries($foSettledList, fn($r) => $r['paid_amount'] ?? 0),
                    ],
                    [
                        'name' => 'POS Settled',
                        'color' => '#0284c7',
                        'data' => $buildMonthlySeries($posSettledList, fn($o) => $o['total_amount'] ?? 0),
                    ],
                ],
            ],
            'tab-unsettled' => [
                'title' => "Unsettled Dues — Monthly FO vs POS Unsettled ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'FO Unsettled (Due)',
                        'color' => '#e11d48',
                        'data' => $buildMonthlySeries($foUnsettledList, fn($r) => $r['remaining_amount'] ?? 0),
                    ],
                    [
                        'name' => 'POS Unsettled',
                        'color' => '#f59e0b',
                        'data' => $buildMonthlySeries($posUnsettledList, fn($o) => $o['total_amount'] ?? 0),
                    ],
                ],
            ],
            'tab-company-settled' => [
                'title' => "Company Settled — Monthly Settled vs Due ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'Company Settled',
                        'color' => '#0d9488',
                        'data' => $buildMonthlySeries($companySettledList, fn($r) => $r['paid_amount'] ?? 0),
                    ],
                    [
                        'name' => 'Remaining Due',
                        'color' => '#64748b',
                        'data' => $buildMonthlySeries($companySettledList, fn($r) => $r['remaining_amount'] ?? 0),
                    ],
                ],
            ],
            'tab-company-unsettled' => [
                'title' => "Company Unsettled — Monthly Paid vs Unsettled Due ({$chartYear}){$companySuffix}",
                'months' => $chartMonthLabels,
                'series' => [
                    [
                        'name' => 'Paid (Partial)',
                        'color' => '#0d9488',
                        'data' => $buildMonthlySeries($companyUnsettledList, fn($r) => $r['paid_amount'] ?? 0),
                    ],
                    [
                        'name' => 'Unsettled Due',
                        'color' => '#d97706',
                        'data' => $buildMonthlySeries($companyUnsettledList, fn($r) => $r['remaining_amount'] ?? 0),
                    ],
                ],
            ],
        ];

        return compact(
            'filterType',
            'filterLabel',
            'startDate',
            'endDate',
            'search',
            'companyFilter',
            'companyFilterOptions',
            'companyDetailsMap',
            'chartDatasets',
            // Front Office Metrics & Lists
            'foTotalPayments',
            'foAdvance',
            'foSettlement',
            'foRunning',
            'foCash',
            'foUpi',
            'foCard',
            'foBank',
            'foOther',
            'foTotalRoomTariffs',
            'foTotalExtraCharged',
            'foTotalExtraPaid',
            'foTotalGrossBill',
            'foTotalPaidOverall',
            'foTotalReceivables',
            'foBookingsLedger',
            // POS Metrics & Lists
            'posGrossSales',
            'posSubtotal',
            'posTaxCollected',
            'posCashSales',
            'posUpiSales',
            'posFolioCharged',
            'posDirectSales',
            'posRoomDiningSales',
            'posTableDineInSales',
            'posTakeawaySales',
            'posOrdersList',
            'posRfOrdersList',
            'posRmfOrdersList',
            'posRfGrossSales',
            'posRfDirectSales',
            'posRfFolioCharged',
            'posRmfGrossSales',
            'posRmfDirectSales',
            'posRmfFolioCharged',
            // Stores Metrics & Lists
            'storeTotalPurchases',
            'storeTotalPlatesInward',
            'storeTotalPlatesOutward',
            'storeInwardCount',
            'storeOutwardCount',
            'storeMovementsList',
            // Separated Settled / Unsettled / Company Lists & Totals
            'foSettledList',
            'foUnsettledList',
            'posSettledList',
            'posUnsettledList',
            'banquetList',
            'banquetSettledList',
            'banquetUnsettledList',
            'banquetGrossTotal',
            'banquetPaidTotal',
            'banquetDueTotal',
            'banquetPaymentsTotal',
            'settledBanquetTotalAmt',
            'unsettledBanquetDueAmt',
            'companySettledList',
            'companyUnsettledList',
            'settledFoTotalAmt',
            'settledPosTotalAmt',
            'settledTotalAmt',
            'settledTotalCount',
            'unsettledFoDueAmt',
            'unsettledPosDueAmt',
            'unsettledTotalAmt',
            'unsettledTotalCount',
            'companySettledTotalAmt',
            'companyUnsettledDueAmt',
            // Consolidated Metrics
            'totalRealizedCollections',
            'totalGrossRevenue',
            'totalOperatingExpenses',
            'netOperatingPosition',
            'consolidatedCash',
            'consolidatedUpi',
            'consolidatedCard',
            'consolidatedBank',
            'consolidatedOther',
            'unifiedReceipts'
        );
    }

    /**
     * Export Accounts Summary & Ledgers to Excel (.xls) — filter-wise or all-time.
     */
    public function export(Request $request)
    {
        $isAll = $request->query('scope') === 'all';
        $scope = $request->query('scope', '');
        $targetReq = $isAll ? new Request(['date_filter' => 'all', 'search' => '']) : $request;
        $d = $this->buildAccountsData($targetReq);

        $mapFoRows = fn(array $list, bool $isCompany = false) => array_map(function ($r) use ($isCompany) {
            if ($isCompany) {
                return [
                    $r['company_name'] ?? '-',
                    $r['booking_number'],
                    $r['folio_number'],
                    $r['guest_name'],
                    $r['room_number'],
                    $r['checkin_date'],
                    $r['checkout_date'],
                    (float)($r['total_bill'] ?? 0),
                    (float)($r['paid_amount'] ?? 0),
                    (float)($r['remaining_amount'] ?? 0),
                    !empty($r['is_settled']) ? 'Settled' : 'Unsettled',
                ];
            }
            return [
                $r['booking_number'],
                $r['folio_number'],
                $r['guest_name'],
                $r['mobile'],
                $r['room_number'],
                $r['checkin_date'],
                $r['checkout_date'],
                $r['status'],
                (float)($r['room_charges'] ?? 0),
                (float)($r['extra_charged'] ?? 0),
                (float)($r['total_bill'] ?? 0),
                (float)($r['paid_amount'] ?? 0),
                (float)($r['remaining_amount'] ?? 0),
                $r['payment_mode'] ?? '-',
            ];
        }, $list);

        $mapPosRows = fn(array $list) => array_map(fn($o) => [
            $o['order_number'] ?? '-',
            $o['pos_category'] ?? 'RF',
            $o['created_at'] ?? '-',
            $o['order_type'] ?? '-',
            ($o['table_number'] ?? '') !== '-' ? $o['table_number'] : ($o['room_number'] ?? '-'),
            $o['customer_name'] ?? 'Guest',
            $o['items_summary'] ?? '-',
            (int)($o['total_plates'] ?? 0),
            (float)($o['subtotal'] ?? 0),
            (float)($o['tax_amount'] ?? 0),
            (float)($o['total_amount'] ?? 0),
            $o['payment_mode'] ?? ($o['billing_type'] ?? '-'),
            $o['payment_status'] ?? '-',
        ], $list);

        $mapStoreRows = fn(array $list) => array_map(fn ($m) => [
            $m['created_at'],
            $m['type'],
            $m['item_name'],
            $m['category'],
            (int) $m['quantity'],
            (float) ($m['unit_cost'] ?? 0),
            (float) ($m['total_cost'] ?? 0),
            $m['reference_no'],
            $m['department'],
            $m['remarks'],
        ], $list);

        $foHeaders = ['Booking #', 'Folio #', 'Guest', 'Mobile', 'Room', 'Check-In', 'Check-Out', 'Status', 'Room Charges', 'Extra/Food Folio', 'Grand Bill', 'Paid', 'Due Balance', 'Payment Mode'];
        $posHeaders = ['Order / Bill #', 'Group (RF/RMF)', 'Date & Time', 'Type', 'Table / Room', 'Guest', 'Items', 'Qty', 'Subtotal', 'GST', 'Total', 'Payment Mode', 'Payment Status'];
        $storeHeaders = ['Date & Time', 'Type', 'Item', 'Category', 'Qty', 'Unit Cost', 'Total Cost', 'Ref #', 'Department', 'Remarks'];
        $companyHeaders = ['Company Name', 'Booking #', 'Folio #', 'Guest', 'Room', 'Check-In', 'Check-Out', 'Grand Bill', 'Paid', 'Balance Due', 'Status'];

        $slug = $isAll ? 'all_time' : ($d['filterType'] . '_' . $d['startDate']->format('Ymd'));
        $subtitle = 'Period: ' . $d['filterLabel'] . (!empty($d['search']) ? ' | Search: ' . $d['search'] : '');

        $scopedExports = [
            'frontoffice' => [
                "front_office_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — FRONT OFFICE LEDGER',
                [[
                    'heading' => 'Front Office Ledger (' . count($d['foBookingsLedger']) . ' records)',
                    'headers' => $foHeaders,
                    'rows' => $mapFoRows($d['foBookingsLedger']),
                ]],
            ],
            'pos' => [
                "pos_sales_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — POS SALES LEDGER (RF & RMF)',
                [
                    [
                        'heading' => '1. POS — Restaurant & Takeaway (/RF) (' . count($d['posRfOrdersList']) . ' records)',
                        'headers' => $posHeaders,
                        'rows' => $mapPosRows($d['posRfOrdersList']),
                    ],
                    [
                        'heading' => '2. POS — Room Service / Dining (/RMF) (' . count($d['posRmfOrdersList']) . ' records)',
                        'headers' => $posHeaders,
                        'rows' => $mapPosRows($d['posRmfOrdersList']),
                    ],
                ],
            ],
            'pos_rf' => [
                "pos_rf_restaurant_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — POS RF (RESTAURANT / TAKEAWAY)',
                [[
                    'heading' => 'POS — RF Restaurant & Takeaway (' . count($d['posRfOrdersList']) . ' records)',
                    'headers' => $posHeaders,
                    'rows' => $mapPosRows($d['posRfOrdersList']),
                ]],
            ],
            'pos_rmf' => [
                "pos_rmf_room_dining_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — POS RMF (ROOM DINING / SERVICE)',
                [[
                    'heading' => 'POS — RMF Room Service / Dining (' . count($d['posRmfOrdersList']) . ' records)',
                    'headers' => $posHeaders,
                    'rows' => $mapPosRows($d['posRmfOrdersList']),
                ]],
            ],
            'stores' => [
                "store_stock_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — STOCK ENTRY (STORE)',
                [[
                    'heading' => 'Stock Entry (Store) (' . count($d['storeMovementsList']) . ' records)',
                    'headers' => $storeHeaders,
                    'rows' => $mapStoreRows($d['storeMovementsList']),
                ]],
            ],
            'settled' => [
                "settled_bills_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — SETTLED BILLS ONLY',
                [
                    [
                        'heading' => '1. Settled — Front Office (' . count($d['foSettledList']) . ' records)',
                        'headers' => $foHeaders,
                        'rows' => $mapFoRows($d['foSettledList']),
                    ],
                    [
                        'heading' => '2. Settled — POS (' . count($d['posSettledList']) . ' records)',
                        'headers' => $posHeaders,
                        'rows' => $mapPosRows($d['posSettledList']),
                    ],
                ],
            ],
            'unsettled' => [
                "unsettled_bills_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — UNSETTLED BILLS ONLY',
                [
                    [
                        'heading' => '1. Unsettled — Front Office (' . count($d['foUnsettledList']) . ' records)',
                        'headers' => $foHeaders,
                        'rows' => $mapFoRows($d['foUnsettledList']),
                    ],
                    [
                        'heading' => '2. Unsettled — POS (' . count($d['posUnsettledList']) . ' records)',
                        'headers' => $posHeaders,
                        'rows' => $mapPosRows($d['posUnsettledList']),
                    ],
                ],
            ],
            'company_settled' => [
                "company_settled_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — COMPANY SETTLED',
                [[
                    'heading' => 'Company Settled (' . count($d['companySettledList']) . ' records)',
                    'headers' => $companyHeaders,
                    'rows' => $mapFoRows($d['companySettledList'], true),
                ]],
            ],
            'company_unsettled' => [
                "company_unsettled_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — COMPANY UNSETTLED',
                [[
                    'heading' => 'Company Unsettled (' . count($d['companyUnsettledList']) . ' records)',
                    'headers' => $companyHeaders,
                    'rows' => $mapFoRows($d['companyUnsettledList'], true),
                ]],
            ],
            'company' => [
                "company_accounts_{$slug}.xlsx",
                'HOTEL SAGAR SONNET — COMPANY ACCOUNTS (SEPARATED)',
                [
                    [
                        'heading' => '1. Company Settled (' . count($d['companySettledList']) . ' records)',
                        'headers' => $companyHeaders,
                        'rows' => $mapFoRows($d['companySettledList'], true),
                    ],
                    [
                        'heading' => '2. Company Unsettled (' . count($d['companyUnsettledList']) . ' records)',
                        'headers' => $companyHeaders,
                        'rows' => $mapFoRows($d['companyUnsettledList'], true),
                    ],
                ],
            ],
        ];

        if ($scope !== '' && isset($scopedExports[$scope])) {
            [$fileName, $docTitle, $scopedSections] = $scopedExports[$scope];
            return ExcelExportHelper::downloadXls($fileName, $docTitle, $subtitle, $scopedSections);
        }

        $sections = [
            [
                'heading' => '1. Front Office Ledger (' . count($d['foBookingsLedger']) . ' records)',
                'headers' => $foHeaders,
                'rows' => $mapFoRows($d['foBookingsLedger']),
            ],
            [
                'heading' => '2. POS Sales Ledger (' . count($d['posOrdersList']) . ' records)',
                'headers' => $posHeaders,
                'rows' => $mapPosRows($d['posOrdersList']),
            ],
            [
                'heading' => '3. Stock Entry (Store) (' . count($d['storeMovementsList']) . ' records)',
                'headers' => $storeHeaders,
                'rows' => $mapStoreRows($d['storeMovementsList']),
            ],
            [
                'heading' => '4. Settled — Front Office (' . count($d['foSettledList']) . ' records)',
                'headers' => $foHeaders,
                'rows' => $mapFoRows($d['foSettledList']),
            ],
            [
                'heading' => '5. Settled — POS (' . count($d['posSettledList']) . ' records)',
                'headers' => $posHeaders,
                'rows' => $mapPosRows($d['posSettledList']),
            ],
            [
                'heading' => '6. Unsettled — Front Office (' . count($d['foUnsettledList']) . ' records)',
                'headers' => $foHeaders,
                'rows' => $mapFoRows($d['foUnsettledList']),
            ],
            [
                'heading' => '7. Unsettled — POS (' . count($d['posUnsettledList']) . ' records)',
                'headers' => $posHeaders,
                'rows' => $mapPosRows($d['posUnsettledList']),
            ],
            [
                'heading' => '8. Company Settled (' . count($d['companySettledList']) . ' records)',
                'headers' => $companyHeaders,
                'rows' => $mapFoRows($d['companySettledList'], true),
            ],
            [
                'heading' => '9. Company Unsettled (' . count($d['companyUnsettledList']) . ' records)',
                'headers' => $companyHeaders,
                'rows' => $mapFoRows($d['companyUnsettledList'], true),
            ],
        ];

        return ExcelExportHelper::downloadXls("accounts_summary_{$slug}.xls", 'HOTEL SAGAR SONNET - ACCOUNTS SUMMARY', $subtitle, $sections);
    }
}

