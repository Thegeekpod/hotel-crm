<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\AppSetting;
use App\Models\BanquetHall;
use App\Models\BanquetBooking;
use App\Models\BanquateHallBooking;
use App\Models\BanquateBookingMenu;
use App\Models\BanquateBookingPayment;
use App\Models\Company;
use App\Models\GstPercentage;
use App\Models\PosItem;
use App\Models\PaymentMode;
use App\Models\HotelService;
use App\Models\RoomServiceOrder;
use App\Models\RoomServiceOrderItem;
use App\Models\Room;
use App\Models\Booking;
use App\Services\KitchenStockService;
use App\Services\StaffLogService;

class BanquetController extends Controller
{
    /**
     * Display the main Banquet & Hall Bookings dashboard.
     */
    public function index(Request $request)
    {
        $halls = BanquetHall::with(['activeHallBooking.menuItems'])->orderBy('id', 'asc')->get();

        $bookingsQuery = BanquateHallBooking::with(['hall', 'menuItems', 'payments'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $bookingsQuery->where('status', $request->status);
        }

        if ($request->filled('hall_id') && $request->hall_id !== 'all') {
            $bookingsQuery->where('banquet_hall_id', $request->hall_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $bookingsQuery->where(function ($q) use ($s) {
                $q->where('booking_number', 'like', "%{$s}%")
                  ->orWhere('guest_name', 'like', "%{$s}%")
                  ->orWhere('guest_phone', 'like', "%{$s}%")
                  ->orWhere('company_name', 'like', "%{$s}%")
                  ->orWhere('event_type', 'like', "%{$s}%")
                  ->orWhereHas('hall', function ($hq) use ($s) {
                      $hq->where('name', 'like', "%{$s}%");
                  });
            });
        }

        $hallBookings = $bookingsQuery->get();
        $posItems = PosItem::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'category', 'price']);
        $banquetPaymentModes = PaymentMode::where('status', 'Active')->pluck('name')->all();
        if (empty($banquetPaymentModes)) {
            $banquetPaymentModes = ['Cash', 'UPI', 'Card', 'Bank Transfer'];
        }

        $totalHalls = $halls->count();
        $occupiedHalls = $halls->where('status', 'Occupied')->count();
        $availableHalls = $halls->where('status', 'Available')->count();
        $activeBookingsCount = BanquateHallBooking::where('status', 'Booked')->count();
        $totalHallRev = (float) BanquateHallBooking::where('status', '!=', 'Cancelled')->sum('hall_total');
        $totalMenuRev = (float) BanquateBookingMenu::whereHas('hallBooking', function ($q) {
            $q->where('status', '!=', 'Cancelled');
        })->sum('total_amount');
        $totalBanquetRevenue = round($totalHallRev + $totalMenuRev, 2);
        $defaultGstBanquet = (float) AppSetting::get('default_gst_banquet', 18.00);
        $gstOptions = GstPercentage::where('status', 'Active')->orderBy('gst_percentage')->pluck('gst_percentage')->all();

        return view('banquet.index', compact(
            'halls',
            'hallBookings',
            'posItems',
            'banquetPaymentModes',
            'gstOptions',
            'totalHalls',
            'availableHalls',
            'occupiedHalls',
            'activeBookingsCount',
            'totalBanquetRevenue',
            'defaultGstBanquet'
        ));
    }

    /**
     * Dedicated page for creating a new Banquet Hall Booking.
     */
    public function createHallBooking(Request $request)
    {
        $halls = BanquetHall::orderBy('id', 'asc')->get();
        $selectedHallId = $request->query('hall_id');
        $gstOptions = GstPercentage::where('status', 'Active')->orderBy('gst_percentage')->pluck('gst_percentage')->all();
        if (empty($gstOptions)) {
            $gstOptions = [0, 5, 12, 18, 28];
        }
        $banquetPaymentModes = PaymentMode::where('status', 'Active')->orderBy('id')->pluck('name')->all();
        if (empty($banquetPaymentModes)) {
            $banquetPaymentModes = ['Cash', 'UPI', 'Card', 'Bank Transfer'];
        }
        $companies = Company::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'gstin', 'address', 'phone']);
        $defaultGstBanquet = (float) AppSetting::get('default_gst_banquet', 18.00);

        return view('banquet.create', compact(
            'halls',
            'selectedHallId',
            'gstOptions',
            'banquetPaymentModes',
            'companies',
            'defaultGstBanquet'
        ));
    }

    /**
     * Dedicated Booking View Page (all details, menu items, advance payments + receipts, 3-type bills, checkout).
     */
    public function showHallBooking(BanquateHallBooking $booking)
    {
        $booking->load(['hall', 'menuItems', 'payments']);
        $posItems = PosItem::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'category', 'price']);
        $gstOptions = GstPercentage::where('status', 'Active')->orderBy('gst_percentage')->pluck('gst_percentage')->all();
        if (empty($gstOptions)) {
            $gstOptions = [0, 5, 12, 18, 28];
        }
        $banquetPaymentModes = PaymentMode::where('status', 'Active')->orderBy('id')->pluck('name')->all();
        if (empty($banquetPaymentModes)) {
            $banquetPaymentModes = ['Cash', 'UPI', 'Card', 'Bank Transfer'];
        }

        return view('banquet.show', compact('booking', 'posItems', 'gstOptions', 'banquetPaymentModes'));
    }

    /**
     * Record an additional Advance / Partial Payment on a Banquet Hall Booking.
     */
    public function storePayment(Request $request, BanquateHallBooking $booking)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_mode' => 'required|string|max:60',
            'reference_no' => 'nullable|string|max:120',
            'remarks' => 'nullable|string|max:250',
        ]);

        $amt = round((float) $validated['amount'], 2);
        $payment = DB::transaction(function () use ($booking, $validated, $amt) {
            $seq = BanquateBookingPayment::count() + 1;
            $rcp = 'BNQ-RCP-' . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

            $p = BanquateBookingPayment::create([
                'banquate_hall_booking_id' => $booking->id,
                'receipt_number' => $rcp,
                'payment_type' => $booking->status === 'Checked Out' ? 'Settlement' : 'Advance',
                'amount' => $amt,
                'payment_mode' => $validated['payment_mode'],
                'reference_no' => $validated['reference_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'received_by' => auth()->user()->name ?? 'Banquet Desk',
                'paid_at' => now(),
            ]);

            $booking->update([
                'advance_amount' => round((float) $booking->advance_amount + $amt, 2),
                'paid_amount' => round((float) $booking->paid_amount + $amt, 2),
                'payment_mode' => $validated['payment_mode'],
            ]);

            return $p;
        });

        StaffLogService::record('banquet', 'Advance Payment Received', [
            'reference_no' => $payment->receipt_number,
            'guest_name' => $booking->guest_name,
            'amount' => $amt,
            'details' => "Booking: {$booking->booking_number} | Mode: {$validated['payment_mode']}",
        ]);

        return response()->json([
            'success' => true,
            'message' => "Advance payment ₹" . number_format($amt, 2) . " recorded ({$payment->receipt_number}).",
            'payment' => $payment,
        ]);
    }

    /**
     * Store a new Banquet Hall Booking (marks hall as Occupied).
     */
    public function storeHallBooking(Request $request)
    {
        $validated = $request->validate([
            'banquet_hall_id' => 'required|exists:banquet_halls,id',
            'guest_name' => 'required|string|max:150',
            'guest_phone' => 'nullable|string|max:30',
            'guest_email' => 'nullable|email|max:150',
            'guest_address' => 'nullable|string|max:300',
            'company_name' => 'nullable|string|max:150',
            'gst_number' => 'nullable|string|max:40',
            'guest_capacity' => 'required|integer|min:1',
            'hall_price' => 'required|numeric|min:0',
            'gst_mode' => 'required|in:including,excluding',
            'gst_percentage' => 'required|numeric|min:0|max:100',
            'booking_date' => 'required|date',
            'start_time' => 'required|string|max:20',
            'duration_hours' => 'required|numeric|min:0.5|max:240',
            'event_type' => 'nullable|string|max:120',
            'remarks' => 'nullable|string|max:1000',
            'advance_amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'nullable|string|max:60',
        ]);

        $hall = BanquetHall::findOrFail($validated['banquet_hall_id']);
        if ($hall->status === 'Occupied' || BanquateHallBooking::where('banquet_hall_id', $hall->id)->where('status', 'Booked')->exists()) {
            return response()->json([
                'success' => false,
                'message' => "Hall \"{$hall->name}\" is currently Occupied. Checkout the active booking first.",
            ], 422);
        }

        $price = round((float) $validated['hall_price'], 2);
        $gstPct = round((float) $validated['gst_percentage'], 2);
        $gstMode = $validated['gst_mode'];

        if ($gstMode === 'including') {
            $hallTotal = $price;
            $hallSubtotal = $gstPct > 0 ? round($hallTotal / (1 + $gstPct / 100), 2) : $hallTotal;
            $hallGstAmount = round($hallTotal - $hallSubtotal, 2);
        } else {
            $hallSubtotal = $price;
            $hallGstAmount = round($hallSubtotal * ($gstPct / 100), 2);
            $hallTotal = round($hallSubtotal + $hallGstAmount, 2);
        }

        $endTime = null;
        try {
            $startDt = Carbon::parse($validated['booking_date'] . ' ' . $validated['start_time']);
            $mins = (int) round((float) $validated['duration_hours'] * 60);
            $endTime = $startDt->copy()->addMinutes($mins)->format('H:i');
        } catch (\Throwable $e) {
            $endTime = null;
        }

        $advance = round((float) ($validated['advance_amount'] ?? 0), 2);
        $paymentReference = $request->input('payment_reference');
        $nextSeq = BanquateHallBooking::count() + 1;
        $bookingNumber = 'BNQ-' . date('Y') . '-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $booking = DB::transaction(function () use ($validated, $hall, $hallSubtotal, $hallGstAmount, $hallTotal, $endTime, $advance, $paymentReference, $bookingNumber, $price, $gstPct, $gstMode) {
            $b = BanquateHallBooking::create([
                'booking_number' => $bookingNumber,
                'banquet_hall_id' => $hall->id,
                'guest_name' => trim($validated['guest_name']),
                'guest_phone' => $validated['guest_phone'] ?? null,
                'guest_email' => $validated['guest_email'] ?? null,
                'guest_address' => $validated['guest_address'] ?? null,
                'company_name' => $validated['company_name'] ?? null,
                'gst_number' => $validated['gst_number'] ?? null,
                'guest_capacity' => (int) $validated['guest_capacity'],
                'hall_price' => $price,
                'gst_mode' => $gstMode,
                'gst_percentage' => $gstPct,
                'hall_subtotal' => $hallSubtotal,
                'hall_gst_amount' => $hallGstAmount,
                'hall_total' => $hallTotal,
                'booking_date' => $validated['booking_date'],
                'start_time' => $validated['start_time'],
                'duration_hours' => (float) $validated['duration_hours'],
                'end_time' => $endTime,
                'event_type' => $validated['event_type'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                'advance_amount' => $advance,
                'paid_amount' => $advance,
                'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                'status' => 'Booked',
            ]);

            $hall->update(['status' => 'Occupied']);

            if ($advance > 0) {
                $rcpSeq = BanquateBookingPayment::count() + 1;
                BanquateBookingPayment::create([
                    'banquate_hall_booking_id' => $b->id,
                    'receipt_number' => 'BNQ-RCP-' . date('Y') . '-' . str_pad((string) $rcpSeq, 4, '0', STR_PAD_LEFT),
                    'payment_type' => 'Advance',
                    'amount' => $advance,
                    'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                    'reference_no' => $paymentReference,
                    'remarks' => 'Initial Advance at Booking',
                    'received_by' => auth()->user()->name ?? 'Banquet Desk',
                    'paid_at' => now(),
                ]);
            }

            return $b;
        });

        StaffLogService::record('banquet', 'Hall Booked', [
            'reference_no' => $booking->booking_number,
            'guest_name' => $booking->guest_name,
            'amount' => $booking->hall_total,
            'details' => "Hall: {$hall->name} | Pax: {$booking->guest_capacity} | Duration: {$booking->duration_hours} hrs | Mode: {$gstMode} GST",
        ]);

        return response()->json([
            'success' => true,
            'message' => "Hall \"{$hall->name}\" booked ({$booking->booking_number}) and marked Occupied.",
            'data' => $booking->load(['hall', 'menuItems']),
        ]);
    }

    /**
     * Dedicated 20% / 40% / 40% Dynamic Menu Selection & Billing Page for a Banquet Booking.
     */
    public function menuBuilder(BanquateHallBooking $booking)
    {
        $booking->load(['hall', 'menuItems', 'payments']);
        $posItems = PosItem::with(['ingredients.storeItem', 'storeItem'])
            ->whereIn('status', ['Active', 'Out of Stock'])
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'price', 'emoji', 'available_plates', 'status', 'raw_stock_qty', 'raw_stock_unit', 'ingredient_name', 'per_plate_qty']);
        $menuCategories = $posItems->pluck('category')->filter()->unique()->values()->all();
        $gstOptions = GstPercentage::where('status', 'Active')->orderBy('gst_percentage')->pluck('gst_percentage')->all();
        if (empty($gstOptions)) {
            $gstOptions = [0, 5, 12, 18, 28];
        }
        $banquetPaymentModes = PaymentMode::where('status', 'Active')->orderBy('id')->pluck('name')->all();
        if (empty($banquetPaymentModes)) {
            $banquetPaymentModes = ['Cash', 'UPI', 'Card', 'Bank Transfer'];
        }

        return view('banquet.menu', compact('booking', 'posItems', 'menuCategories', 'gstOptions', 'banquetPaymentModes'));
    }

    /**
     * Add multiple menu/food items to a Banquet Hall Booking (supports including/excluding GST + optional advance).
     */
    public function addMenuItems(Request $request, BanquateHallBooking $booking)
    {
        if ($booking->status === 'Checked Out') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot add menu items to a checked-out booking.',
            ], 422);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.pos_item_id' => 'nullable|integer',
            'items.*.item_name' => 'required|string|max:180',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.gst_percentage' => 'required|numeric|min:0|max:100',
            'items.*.gst_mode' => 'nullable|in:including,excluding',
            'gst_mode' => 'nullable|in:including,excluding',
            'advance_amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'nullable|string|max:60',
            'payment_reference' => 'nullable|string|max:120',
        ]);

        $defaultMode = $validated['gst_mode'] ?? 'excluding';
        $advAmt = round((float) ($validated['advance_amount'] ?? 0), 2);
        $payMode = $validated['payment_mode'] ?? 'Cash';
        $payRef = $validated['payment_reference'] ?? null;

        $addedTotal = 0;
        try {
            DB::transaction(function () use ($validated, $booking, $defaultMode, $advAmt, $payMode, $payRef, &$addedTotal) {
                // Aggregate total requested qty per pos_item_id for accurate stock validation
                $reqQtyByPosId = [];
                foreach ($validated['items'] as $item) {
                    if (!empty($item['pos_item_id'])) {
                        $pid = (int) $item['pos_item_id'];
                        $reqQtyByPosId[$pid] = ($reqQtyByPosId[$pid] ?? 0) + (int) $item['quantity'];
                    }
                }

                foreach ($reqQtyByPosId as $pid => $totalReqQty) {
                    $posDish = PosItem::with(['ingredients.storeItem', 'storeItem'])->lockForUpdate()->find($pid);
                    if (!$posDish) {
                        continue;
                    }
                    $available = (int) ($posDish->available_plates ?? 0);
                    $hasTracking = ($posDish->available_plates !== null) || $posDish->ingredients->isNotEmpty() || ($posDish->storeItem !== null);
                    if ($hasTracking && $totalReqQty > $available) {
                        throw new \RuntimeException("Insufficient stock for \"{$posDish->name}\". Available: {$available}, Requested: {$totalReqQty}.");
                    }
                }

                foreach ($validated['items'] as $item) {
                    $qty = (int) $item['quantity'];
                    $unit = round((float) $item['unit_price'], 2);
                    $gstPct = round((float) $item['gst_percentage'], 2);
                    $mode = $item['gst_mode'] ?? $defaultMode;
                    $lineGross = round($qty * $unit, 2);

                    if ($mode === 'including') {
                        $tot = $lineGross;
                        $sub = $gstPct > 0 ? round($tot / (1 + $gstPct / 100), 2) : $tot;
                        $gstAmt = round($tot - $sub, 2);
                    } else {
                        $sub = $lineGross;
                        $gstAmt = round($sub * ($gstPct / 100), 2);
                        $tot = round($sub + $gstAmt, 2);
                    }
                    $addedTotal += $tot;

                    BanquateBookingMenu::create([
                        'banquate_hall_booking_id' => $booking->id,
                        'pos_item_id' => $item['pos_item_id'] ?? null,
                        'item_name' => trim($item['item_name']),
                        'quantity' => $qty,
                        'unit_price' => $unit,
                        'gst_mode' => $mode,
                        'gst_percentage' => $gstPct,
                        'subtotal' => $sub,
                        'gst_amount' => $gstAmt,
                        'total_amount' => $tot,
                    ]);

                    // Deduct kitchen stock for linked POS item
                    if (!empty($item['pos_item_id'])) {
                        $posDish = PosItem::lockForUpdate()->find((int) $item['pos_item_id']);
                        if ($posDish) {
                            KitchenStockService::deductStockForOrderItem(
                                $posDish,
                                $qty,
                                $booking->booking_number,
                                'Banquet Menu Order'
                            );
                        }
                    }
                }

                if ($advAmt > 0) {
                    $rcpSeq = BanquateBookingPayment::count() + 1;
                    BanquateBookingPayment::create([
                        'banquate_hall_booking_id' => $booking->id,
                        'receipt_number' => 'BNQ-RCP-' . date('Y') . '-' . str_pad((string) $rcpSeq, 4, '0', STR_PAD_LEFT),
                        'payment_type' => 'Advance',
                        'amount' => $advAmt,
                        'payment_mode' => $payMode,
                        'reference_no' => $payRef,
                        'remarks' => 'Advance during Menu Addition',
                        'received_by' => auth()->user()->name ?? 'Banquet Desk',
                        'paid_at' => now(),
                    ]);

                    $booking->update([
                        'advance_amount' => round((float) $booking->advance_amount + $advAmt, 2),
                        'paid_amount' => round((float) $booking->paid_amount + $advAmt, 2),
                        'payment_mode' => $payMode,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        StaffLogService::record('banquet', 'Menu Items Added', [
            'reference_no' => $booking->booking_number,
            'guest_name' => $booking->guest_name,
            'amount' => round($addedTotal, 2),
            'details' => 'Added ' . count($validated['items']) . ' food/menu item(s) (' . $defaultMode . ' GST)' . ($advAmt > 0 ? " + Advance ₹{$advAmt}" : ''),
        ]);

        return response()->json([
            'success' => true,
            'message' => count($validated['items']) . ' menu item(s) added successfully.',
            'data' => $booking->fresh(['hall', 'menuItems', 'payments']),
        ]);
    }

    /**
     * Update quantity of an existing Banquet Menu item and adjust kitchen stock accordingly.
     */
    public function updateMenuItemQty(Request $request, BanquateHallBooking $booking, BanquateBookingMenu $menuItem)
    {
        if ($booking->status === 'Checked Out') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot modify menu quantity after checkout.',
            ], 422);
        }

        if ((int) $menuItem->banquate_hall_booking_id !== (int) $booking->id) {
            abort(404);
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $newQty = (int) $validated['quantity'];
        $oldQty = (int) $menuItem->quantity;
        $diff = $newQty - $oldQty;

        if ($diff === 0) {
            return response()->json([
                'success' => true,
                'message' => 'Quantity unchanged.',
                'data' => $booking->fresh(['hall', 'menuItems']),
            ]);
        }

        try {
            DB::transaction(function () use ($booking, $menuItem, $newQty, $oldQty, $diff) {
                if ($menuItem->pos_item_id) {
                    $posDish = PosItem::with(['ingredients.storeItem', 'storeItem'])->lockForUpdate()->find((int) $menuItem->pos_item_id);
                    if ($posDish) {
                        if ($diff > 0) {
                            $available = (int) ($posDish->available_plates ?? 0);
                            $hasTracking = ($posDish->available_plates !== null) || $posDish->ingredients->isNotEmpty() || ($posDish->storeItem !== null);
                            if ($hasTracking && $diff > $available) {
                                throw new \RuntimeException("Insufficient stock for \"{$posDish->name}\". Only {$available} more available (max qty: " . ($oldQty + $available) . ").");
                            }
                            KitchenStockService::deductStockForOrderItem(
                                $posDish,
                                $diff,
                                $booking->booking_number,
                                'Banquet Qty Increase'
                            );
                        } else {
                            KitchenStockService::restoreStockForOrderItem(
                                $posDish,
                                abs($diff),
                                $booking->booking_number,
                                auth()->user()->name ?? 'Banquet Desk'
                            );
                        }
                    }
                }

                $unit = (float) $menuItem->unit_price;
                $gstPct = (float) $menuItem->gst_percentage;
                $mode = $menuItem->gst_mode ?: 'excluding';
                $lineGross = round($newQty * $unit, 2);

                if ($mode === 'including') {
                    $tot = $lineGross;
                    $sub = $gstPct > 0 ? round($tot / (1 + $gstPct / 100), 2) : $tot;
                    $gstAmt = round($tot - $sub, 2);
                } else {
                    $sub = $lineGross;
                    $gstAmt = round($sub * ($gstPct / 100), 2);
                    $tot = round($sub + $gstAmt, 2);
                }

                $menuItem->update([
                    'quantity' => $newQty,
                    'subtotal' => $sub,
                    'gst_amount' => $gstAmt,
                    'total_amount' => $tot,
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        StaffLogService::record('banquet', 'Updated Menu Qty', [
            'reference_no' => $booking->booking_number,
            'guest_name' => $booking->guest_name,
            'amount' => (float) $menuItem->fresh()->total_amount,
            'details' => "{$menuItem->item_name}: Qty {$oldQty} → {$newQty} (stock adjusted by " . ($diff > 0 ? "-{$diff}" : '+' . abs($diff)) . ')',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Quantity updated and stock adjusted.',
            'data' => $booking->fresh(['hall', 'menuItems']),
        ]);
    }

    /**
     * Remove a menu item from a Banquet Hall Booking (and restore kitchen stock).
     */
    public function removeMenuItem(BanquateHallBooking $booking, BanquateBookingMenu $menuItem)
    {
        if ($booking->status === 'Checked Out') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot remove items after checkout.',
            ], 422);
        }

        if ((int) $menuItem->banquate_hall_booking_id !== (int) $booking->id) {
            abort(404);
        }

        $itemName = $menuItem->item_name;
        $itemAmt = (float) $menuItem->total_amount;
        $qtyRestored = (int) $menuItem->quantity;

        DB::transaction(function () use ($booking, $menuItem, $qtyRestored) {
            if ($menuItem->pos_item_id) {
                $posDish = PosItem::lockForUpdate()->find((int) $menuItem->pos_item_id);
                if ($posDish) {
                    KitchenStockService::restoreStockForOrderItem(
                        $posDish,
                        $qtyRestored,
                        $booking->booking_number,
                        auth()->user()->name ?? 'Banquet Desk'
                    );
                }
            }
            $menuItem->delete();
        });

        StaffLogService::record('banquet', 'Removed Menu Item', [
            'reference_no' => $booking->booking_number,
            'guest_name' => $booking->guest_name,
            'amount' => $itemAmt,
            'details' => "Removed {$qtyRestored}x {$itemName} (₹" . number_format($itemAmt, 2) . ", stock restored) from " . ($booking->hall->name ?? 'Hall'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Menu item removed.',
            'data' => $booking->fresh(['hall', 'menuItems']),
        ]);
    }

    /**
     * Compute banquet overall discount in rupees (clamped to gross total).
     */
    private function computeBanquetDiscount(BanquateHallBooking $booking, string $type, float $value): float
    {
        $menuTotal = (float) $booking->menuItems()->sum('total_amount');
        $gross = round((float) $booking->hall_total + $menuTotal, 2);
        $val = max(0.0, $value);

        if ($type === 'percentage') {
            $pct = min(100.0, $val);
            return round($gross * ($pct / 100), 2);
        }

        return round(min($gross, $val), 2);
    }

    /**
     * Apply or update overall discount on a Banquet Hall Booking.
     */
    public function applyDiscount(Request $request, BanquateHallBooking $booking)
    {
        if ($booking->status === 'Checked Out') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot modify discount after checkout.',
            ], 422);
        }

        $validated = $request->validate([
            'discount_type' => 'required|in:amount,percentage',
            'discount_value' => 'required|numeric|min:0',
        ]);

        $type = $validated['discount_type'];
        $val = round((float) $validated['discount_value'], 2);
        $discAmt = $this->computeBanquetDiscount($booking, $type, $val);

        $booking->update([
            'discount_type' => $type,
            'discount_value' => $type === 'percentage' ? min(100.0, $val) : $discAmt,
            'discount_amount' => $discAmt,
        ]);

        StaffLogService::record('banquet', 'Overall Discount Applied', [
            'reference_no' => $booking->booking_number,
            'guest_name' => $booking->guest_name,
            'amount' => $discAmt,
            'details' => "Type: {$type} | Value: {$val} | Discount: ₹" . number_format($discAmt, 2),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Overall discount updated.',
            'data' => $booking->fresh(['hall', 'menuItems', 'payments']),
        ]);
    }

    /**
     * Settle and Checkout a Banquet Hall Booking (marks hall Available again).
     */
    public function checkoutHallBooking(Request $request, BanquateHallBooking $booking)
    {
        if ($booking->status === 'Checked Out') {
            return response()->json([
                'success' => false,
                'message' => 'This hall booking is already checked out.',
            ], 422);
        }

        $validated = $request->validate([
            'final_payment' => 'required|numeric|min:0',
            'payment_mode' => 'required|string|max:60',
            'remarks' => 'nullable|string|max:1000',
            'discount_type' => 'nullable|in:amount,percentage',
            'discount_value' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $booking) {
            $finalAmt = round((float) $validated['final_payment'], 2);
            $newPaid = round((float) $booking->paid_amount + $finalAmt, 2);
            $invNo = $booking->invoice_number ?: ('BNQ-INV-' . date('Y') . '-' . str_pad((string) $booking->id, 4, '0', STR_PAD_LEFT));

            $updateData = [
                'paid_amount' => $newPaid,
                'payment_mode' => $validated['payment_mode'],
                'invoice_number' => $invNo,
                'remarks' => $validated['remarks'] ? trim(($booking->remarks ? $booking->remarks . ' | ' : '') . $validated['remarks']) : $booking->remarks,
                'status' => 'Checked Out',
                'checked_out_at' => now(),
            ];

            if (isset($validated['discount_type']) && isset($validated['discount_value'])) {
                $dType = $validated['discount_type'];
                $dVal = round((float) $validated['discount_value'], 2);
                $dAmt = $this->computeBanquetDiscount($booking, $dType, $dVal);
                $updateData['discount_type'] = $dType;
                $updateData['discount_value'] = $dType === 'percentage' ? min(100.0, $dVal) : $dAmt;
                $updateData['discount_amount'] = $dAmt;
            }

            $booking->update($updateData);

            if ($finalAmt > 0) {
                $rcpSeq = BanquateBookingPayment::count() + 1;
                BanquateBookingPayment::create([
                    'banquate_hall_booking_id' => $booking->id,
                    'receipt_number' => 'BNQ-RCP-' . date('Y') . '-' . str_pad((string) $rcpSeq, 4, '0', STR_PAD_LEFT),
                    'payment_type' => 'Settlement',
                    'amount' => $finalAmt,
                    'payment_mode' => $validated['payment_mode'],
                    'remarks' => $validated['remarks'] ?: 'Final Checkout Settlement',
                    'received_by' => auth()->user()->name ?? 'Banquet Desk',
                    'paid_at' => now(),
                ]);
            }

            if ($booking->hall) {
                $booking->hall->update(['status' => 'Available']);
            }
        });

        $booking->refresh();
        $menuTotal = (float) $booking->menuItems()->sum('total_amount');
        $grandTotal = max(0, round((float) $booking->hall_total + $menuTotal - (float) $booking->discount_amount, 2));

        StaffLogService::record('banquet', 'Hall Checked Out', [
            'reference_no' => $booking->booking_number,
            'guest_name' => $booking->guest_name,
            'amount' => $grandTotal,
            'details' => "Hall: " . ($booking->hall->name ?? '-') . " | Final Payment: ₹" . number_format((float)$validated['final_payment'], 2) . " ({$validated['payment_mode']})",
        ]);

        return response()->json([
            'success' => true,
            'message' => "Booking {$booking->booking_number} checked out. Hall is now Available.",
            'data' => $booking->fresh(['hall', 'menuItems']),
        ]);
    }

    /**
     * Store a new Room Service / Amenity Order.
     */
    public function storeRoomOrder(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'nullable|exists:hotel_services,id',
            'items.*.name' => 'required|string|max:255',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.instructions' => 'nullable|string|max:255',
            'payment_status' => 'required|in:Charged to Room Folio,Paid Cash,Paid UPI/Card,Pending',
            'special_instructions' => 'nullable|string|max:500',
            'served_by' => 'nullable|string|max:100',
        ]);

        $room = Room::with('activeBooking.guest')->findOrFail($validated['room_id']);
        $booking = $room->activeBooking;
        $guestName = $booking?->guest?->guest_name ?? 'In-House Guest';

        $subtotal = 0;
        foreach ($validated['items'] as $item) {
            $subtotal += ($item['price'] * $item['quantity']);
        }

        $taxRate = (float) AppSetting::get('default_gst_banquet', 5.00);
        $tax = round($subtotal * ($taxRate / 100), 2);
        $total = $subtotal + $tax;

        $nextOrderNo = 'ORD-' . date('Y') . '-' . str_pad((RoomServiceOrder::count() + 1), 3, '0', STR_PAD_LEFT);

        DB::beginTransaction();
        try {
            $order = RoomServiceOrder::create([
                'order_number' => $nextOrderNo,
                'room_id' => $room->id,
                'booking_id' => $booking?->id,
                'guest_name' => $guestName,
                'room_number' => $room->room_number,
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'payment_status' => $validated['payment_status'],
                'order_status' => 'Received',
                'delivery_time' => '30-45 mins',
                'special_instructions' => $validated['special_instructions'] ?? null,
                'served_by' => $validated['served_by'] ?? 'Room Service Desk',
            ]);

            foreach ($validated['items'] as $it) {
                RoomServiceOrderItem::create([
                    'room_service_order_id' => $order->id,
                    'hotel_service_id' => $it['service_id'] ?? null,
                    'item_name' => $it['name'],
                    'unit_price' => $it['price'],
                    'quantity' => $it['quantity'],
                    'line_total' => $it['price'] * $it['quantity'],
                    'instructions' => $it['instructions'] ?? null,
                ]);
            }

            // If charged to room folio, we can append to booking remarks or balance if needed
            if ($validated['payment_status'] === 'Charged to Room Folio' && $booking) {
                $booking->balance = ($booking->balance ?: 0) + $total;
                $booking->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Room Order {$order->order_number} for Room {$room->room_number} placed successfully!",
                'order' => $order->load('items', 'room')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error placing room order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update room order status (Received -> Preparing -> Out for Delivery -> Delivered -> Cancelled).
     */
    public function updateOrderStatus(Request $request, RoomServiceOrder $order)
    {
        $validated = $request->validate([
            'order_status' => 'required|in:Received,Preparing,Out for Delivery,Delivered,Cancelled',
        ]);

        $order->order_status = $validated['order_status'];
        $order->save();

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->order_number} status updated to {$order->order_status}.",
            'order' => $order
        ]);
    }

    /**
     * Get room order details for modal view.
     */
    public function getOrderDetails(RoomServiceOrder $order)
    {
        $order->load(['room', 'booking.guest', 'items.service']);

        return response()->json([
            'success' => true,
            'order' => $order
        ]);
    }

    /**
     * Store a new Banquet Event Hall booking.
     */
    public function storeBanquetBooking(Request $request)
    {
        $validated = $request->validate([
            'banquet_hall_id' => 'required|exists:banquet_halls,id',
            'client_name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'event_name' => 'required|string|max:255',
            'event_date' => 'required|date',
            'time_slot' => 'required|string|max:100',
            'guaranteed_pax' => 'required|integer|min:1',
            'hall_rental' => 'required|numeric|min:0',
            'catering_per_plate' => 'nullable|numeric|min:0',
            'advance_paid' => 'nullable|numeric|min:0',
            'function_sheet_notes' => 'nullable|string|max:1000',
        ]);

        $hallRental = (float) $validated['hall_rental'];
        $plate = (float) ($validated['catering_per_plate'] ?? 0);
        $pax = (int) $validated['guaranteed_pax'];
        $total = $hallRental + ($plate * $pax);
        $advance = (float) ($validated['advance_paid'] ?? 0);
        $balance = max(0, $total - $advance);

        $nextRef = 'BNQ-' . date('Y') . '-' . str_pad((BanquetBooking::count() + 1), 3, '0', STR_PAD_LEFT);

        $booking = BanquetBooking::create([
            'booking_reference' => $nextRef,
            'banquet_hall_id' => $validated['banquet_hall_id'],
            'client_name' => $validated['client_name'],
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'event_name' => $validated['event_name'],
            'event_date' => $validated['event_date'],
            'time_slot' => $validated['time_slot'],
            'guaranteed_pax' => $pax,
            'hall_rental' => $hallRental,
            'catering_per_plate' => $plate,
            'total_amount' => $total,
            'advance_paid' => $advance,
            'balance_due' => $balance,
            'status' => 'Confirmed',
            'function_sheet_notes' => $validated['function_sheet_notes'] ?? null,
        ]);

        // Update hall status
        $hall = BanquetHall::find($validated['banquet_hall_id']);
        if ($hall) {
            $hall->status = 'Reserved';
            $hall->save();
        }

        return response()->json([
            'success' => true,
            'message' => "Banquet Hall Booking {$booking->booking_reference} registered successfully!",
            'booking' => $booking->load('hall')
        ]);
    }

    /**
     * Get function sheet for an event.
     */
    public function getFunctionSheet(BanquetBooking $booking)
    {
        $booking->load('hall');

        return response()->json([
            'success' => true,
            'booking' => $booking
        ]);
    }
}
