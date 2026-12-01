<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PosItem;
use App\Models\AppSetting;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\Room;
use App\Models\Booking;
use App\Models\RoomServiceOrder;
use App\Models\RoomServiceOrderItem;
use App\Models\StoreItem;
use App\Models\StoreMovement;
use App\Models\TableManage;
use App\Services\FoodAdvanceService;

class PosController extends Controller
{
    /**
     * Display the Sea Breeze Dining & In-Room Dining POS screen.
     */
    public function index(Request $request)
    {
        // 1. Fetch Menu Items grouped by Category
        $itemsQuery = PosItem::where('status', '!=', 'Inactive');
        
        if ($request->filled('category') && $request->category !== 'all') {
            $itemsQuery->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $itemsQuery->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhereHas('storeItem', function ($sq) use ($s) {
                      $sq->where('sku', 'like', "%{$s}%");
                  });
            });
        }

        $menuItems = $itemsQuery->with(['ingredients.storeItem', 'storeItem'])->orderBy('category')->orderBy('name')->get();

        // 2. Currently residing Checked In guests (Only checked in status & primary guests)
        $validStatuses = ['Checked In', 'Stay Over'];
        $rooms = Room::with(['bookings' => function ($q) use ($validStatuses) {
            $q->whereIn('status', $validStatuses)
              ->with(['guest', 'primaryBooking.guest', 'company', 'primaryBooking.company'])
              ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
              ->latest('id');
        }])
        ->whereHas('bookings', function ($q) use ($validStatuses) {
            $q->whereIn('status', $validStatuses);
        })
        ->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')
        ->get();

        $selectableRooms = collect();
        foreach ($rooms as $room) {
            $primaryBooking = $room->bookings->first(function ($b) {
                return is_null($b->primary_booking_id);
            }) ?? $room->bookings->first();

            if (!$primaryBooking) continue;

            $primaryGuest = $primaryBooking->primaryBooking?->guest ?? $primaryBooking->guest;
            if (!$primaryGuest) continue;

            $faSummary = FoodAdvanceService::calculateSummary($primaryBooking);

            $effectiveBooking = $primaryBooking->primaryBooking ?? $primaryBooking;
            $foodDiscType = $primaryBooking->food_discount ?? $effectiveBooking->food_discount;
            $foodDiscVal = (float)($primaryBooking->food_value ?? ($effectiveBooking->food_value ?? 0));
            $companyObj = $primaryBooking->company ?? $effectiveBooking->company;
            if ($foodDiscVal <= 0 && $companyObj) {
                $foodDiscType = $companyObj->food_discount ?? 'percentage';
                $foodDiscVal = (float)($companyObj->food_value ?? 0);
            }

            $selectableRooms->push((object)[
                'id' => $room->id,
                'room_number' => $room->room_number,
                'guest_name' => trim($primaryGuest->guest_name),
                'booking_id' => $primaryBooking->id,
                'status' => $primaryBooking->status,
                'has_food_advance' => $faSummary['has_food_advance'],
                'food_advance_amount' => $faSummary['advance_amount'],
                'remaining_advance' => $faSummary['remaining_advance'],
                'used_food_advance' => $faSummary['used_amount'],
                'fa_summary' => $faSummary,
                'has_food_discount' => $foodDiscVal > 0,
                'food_discount' => $foodDiscType ?: 'percentage',
                'food_value' => $foodDiscVal,
                'formatted_food_discount' => $foodDiscVal > 0 ? ($foodDiscType === 'amount' ? '₹' . number_format($foodDiscVal, 2) : $foodDiscVal . '%') : '0%',
            ]);
        }

        // 3. Today's POS Orders (both Bills and KOTs)
        $recentOrders = PosOrder::with(['items', 'room', 'booking.guest'])
            ->latest()
            ->take(25)
            ->get();

        // 4. Metrics
        $todayOrdersCount = PosOrder::whereDate('created_at', today())->count();
        $todaySalesTotal = PosOrder::whereDate('created_at', today())
            ->where('is_kot', false)
            ->where('status', '!=', 'Cancelled')
            ->sum('total_amount');
        $activeKotCount = PosOrder::whereIn('status', ['Received', 'In Kitchen'])
            ->where(function ($q) {
                $q->where('is_kot', true)->orWhere('payment_status', 'Pending');
            })
            ->count();
        $chargedToRoomCount = PosOrder::whereDate('created_at', today())
            ->where('billing_type', 'Charged to Room Folio')
            ->where('is_kot', false)
            ->count();

        // Categories list directly from Store Menus
        $menuCategories = \App\Models\StoreCategory::where('status', 'Active')->orderBy('name')->pluck('name')->toArray();
        if (empty($menuCategories)) {
            $menuCategories = ['Breakfast', 'Starters', 'Main Course', 'Beverages', 'Desserts'];
        }

        // 5. Tables: With their active running KOTs
        $defaultGstPos = (float) AppSetting::get('default_gst_pos', 5.00);

        $allTables = TableManage::with(['activeKots' => function ($q) {
            $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
        }])->orderBy('id', 'asc')->get();

        $availableTables = $allTables->where('status', 'available')->values();

        // 6. Build structured table active sessions map for the frontend
        $tableSessions = $this->buildTableSessionsMap($allTables, $defaultGstPos);

        return view('pos.index', compact(
            'menuItems',
            'selectableRooms',
            'recentOrders',
            'todayOrdersCount',
            'todaySalesTotal',
            'activeKotCount',
            'chargedToRoomCount',
            'menuCategories',
            'availableTables',
            'allTables',
            'defaultGstPos',
            'tableSessions'
        ));
    }

    /**
     * Display dedicated POS Orders & KOT History page.
     */
    public function ordersIndex(Request $request)
    {
        $query = PosOrder::with(['items', 'room', 'booking.guest', 'parentOrder'])->latest();

        // Search
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('kot_number', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('customer_phone', 'like', "%{$s}%")
                  ->orWhere('table_number', 'like', "%{$s}%")
                  ->orWhere('room_number', 'like', "%{$s}%")
                  ->orWhereHas('items', function ($iq) use ($s) {
                      $iq->where('item_name', 'like', "%{$s}%");
                  });
            });
        }

        // Order Type filter
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('order_type', $request->type);
        }

        // Document Nature filter (KOT vs Final Bill)
        if ($request->filled('nature') && $request->nature !== 'all') {
            if ($request->nature === 'kot') {
                $query->where('is_kot', true);
            } elseif ($request->nature === 'bill') {
                $query->where('is_kot', false);
            }
        }

        // Status filter
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Billing Mode filter
        if ($request->filled('billing_type') && $request->billing_type !== 'all') {
            $query->where('billing_type', $request->billing_type);
        }

        // Date filter
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // Calculate summary metrics
        $totalOrdersCount = PosOrder::count();
        $totalSales = PosOrder::where('is_kot', false)->where('status', '!=', 'Cancelled')->sum('total_amount');
        $kitchenActiveCount = PosOrder::whereIn('status', ['Received', 'In Kitchen'])->count();
        $completedCount = PosOrder::where('status', 'Completed')->count();
        $cancelledCount = PosOrder::where('status', 'Cancelled')->count();
        $roomFolioCount = PosOrder::where('billing_type', 'Charged to Room Folio')->where('is_kot', false)->count();

        // Backend Pagination
        $perPage = $request->query('per_page', 10);
        if ($perPage === 'all') {
            $orders = $query->paginate(1000)->withQueryString();
        } else {
            $perPage = (int)$perPage > 0 ? (int)$perPage : 10;
            $orders = $query->paginate($perPage)->withQueryString();
        }

        return view('pos.orders', compact(
            'orders',
            'totalOrdersCount',
            'totalSales',
            'kitchenActiveCount',
            'completedCount',
            'cancelledCount',
            'roomFolioCount'
        ));
    }

    /**
     * Display comprehensive POS Sales & Dining Analytics Reports.
     */
    public function reportsIndex(Request $request)
    {
        // 1. Filter parameters
        $dateFilter = $request->query('date_filter', 'all');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $tableId = $request->query('table_id', 'all');
        $roomId = $request->query('room_id', 'all');
        $orderType = $request->query('order_type', 'all');
        $billingType = $request->query('billing_type', 'all');
        $nature = $request->query('nature', 'all'); // 'all', 'bill', 'kot'
        $search = trim($request->query('search', ''));
        $perPage = $request->query('per_page', 25);

        // Base query
        $baseQuery = PosOrder::query();

        // Apply Date Filter
        if ($dateFilter === 'today') {
            $baseQuery->whereDate('created_at', today());
        } elseif ($dateFilter === 'yesterday') {
            $baseQuery->whereDate('created_at', today()->subDay());
        } elseif ($dateFilter === 'this_week') {
            $baseQuery->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($dateFilter === 'this_month') {
            $baseQuery->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        } elseif ($dateFilter === 'last_month') {
            $baseQuery->whereBetween('created_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()]);
        } elseif ($dateFilter === 'custom' || (!empty($startDate) && !empty($endDate))) {
            if (!empty($startDate)) {
                $baseQuery->whereDate('created_at', '>=', $startDate);
            }
            if (!empty($endDate)) {
                $baseQuery->whereDate('created_at', '<=', $endDate);
            }
        }

        // Table filter (By Table)
        if ($tableId && $tableId !== 'all') {
            $tbl = TableManage::find($tableId);
            $tblNum = $tbl ? $tbl->table_number : $tableId;
            $baseQuery->where(function($q) use ($tableId, $tblNum) {
                $q->where('table_id', $tableId)
                  ->orWhere('table_number', $tblNum)
                  ->orWhere('table_number', 'like', "%{$tblNum}%");
            });
        }

        // Room filter (By Room)
        if ($roomId && $roomId !== 'all') {
            $rm = Room::find($roomId);
            $rmNum = $rm ? $rm->room_number : $roomId;
            $baseQuery->where(function($q) use ($roomId, $rmNum) {
                $q->where('room_id', $roomId)
                  ->orWhere('room_number', $rmNum);
            });
        }

        // Order Type filter
        if ($orderType && $orderType !== 'all') {
            $baseQuery->where('order_type', $orderType);
        }

        // Billing Type filter
        if ($billingType && $billingType !== 'all') {
            $baseQuery->where('billing_type', $billingType);
        }

        // Nature filter (Master Bills vs KOT tickets)
        if ($nature && $nature !== 'all') {
            if ($nature === 'bill') {
                $baseQuery->where('is_kot', false);
            } elseif ($nature === 'kot') {
                $baseQuery->where('is_kot', true);
            }
        }

        // Search
        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('kot_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('table_number', 'like', "%{$search}%")
                  ->orWhere('room_number', 'like', "%{$search}%")
                  ->orWhereHas('items', function ($iq) use ($search) {
                      $iq->where('item_name', 'like', "%{$search}%");
                  });
            });
        }

        // CSV Export if requested
        if ($request->query('export') === 'csv') {
            $filename = 'pos_report_' . date('Y-m-d_His') . '.csv';
            $exportOrders = (clone $baseQuery)->with(['items', 'room', 'booking.guest', 'tableManage'])->latest()->get();

            return response()->stream(function() use ($exportOrders) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, [
                    'Order / KOT #',
                    'Date & Time',
                    'Type',
                    'Nature',
                    'Table',
                    'Room',
                    'Customer / Guest',
                    'Items Summary',
                    'Total Qty',
                    'Subtotal (INR)',
                    'Discount (INR)',
                    'Tax (INR)',
                    'Total Amount (INR)',
                    'Billing Mode',
                    'Payment Status',
                    'Order Status'
                ]);

                foreach ($exportOrders as $ord) {
                    $itemsSummary = $ord->items->map(fn($it) => $it->item_name . ' (x' . $it->quantity . ')')->implode(', ');
                    $totalQty = $ord->items->sum('quantity');
                    $guestName = $ord->customer_name ?: ($ord->booking?->guest?->name ?? 'Walk-in');

                    fputcsv($handle, [
                        $ord->order_number ?: $ord->kot_number,
                        $ord->created_at ? $ord->created_at->format('Y-m-d H:i') : '',
                        $ord->order_type,
                        $ord->is_kot ? 'KOT' : 'Master Bill',
                        $ord->table_number ? 'Table ' . $ord->table_number : ($ord->tableManage ? 'Table ' . $ord->tableManage->table_number : '-'),
                        $ord->room_number ? 'Room ' . $ord->room_number : ($ord->room ? 'Room ' . $ord->room->room_number : '-'),
                        $guestName,
                        $itemsSummary,
                        $totalQty,
                        number_format((float)$ord->subtotal, 2, '.', ''),
                        number_format((float)$ord->discount_amount, 2, '.', ''),
                        number_format((float)$ord->tax_amount, 2, '.', ''),
                        number_format((float)$ord->total_amount, 2, '.', ''),
                        $ord->billing_type,
                        $ord->payment_status,
                        $ord->status
                    ]);
                }
                fclose($handle);
            }, 200, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        // 2. High-Level KPI Summary Metrics
        $totalOrdersCount = (clone $baseQuery)->count();
        $masterBillsCount = (clone $baseQuery)->where('is_kot', false)->count();
        $kotCount = (clone $baseQuery)->where('is_kot', true)->count();

        // Financial totals (for master bills or non-cancelled sales)
        $salesSourceQuery = ($nature === 'kot') 
            ? (clone $baseQuery)->where('status', '!=', 'Cancelled')
            : (clone $baseQuery)->where('is_kot', false)->where('status', '!=', 'Cancelled');

        $totalRevenue = (clone $salesSourceQuery)->sum('total_amount');
        $totalSubtotal = (clone $salesSourceQuery)->sum('subtotal');
        $totalDiscounts = (clone $salesSourceQuery)->sum('discount_amount');
        $totalTax = (clone $salesSourceQuery)->sum('tax_amount');

        // Revenue by Order Type
        $roomDiningRevenue = (clone $salesSourceQuery)->where('order_type', 'Room Dining')->sum('total_amount');
        $roomDiningCount = (clone $salesSourceQuery)->where('order_type', 'Room Dining')->count();

        $tableDineInRevenue = (clone $salesSourceQuery)->where('order_type', 'Table Dine-in')->sum('total_amount');
        $tableDineInCount = (clone $salesSourceQuery)->where('order_type', 'Table Dine-in')->count();

        $takeawayRevenue = (clone $salesSourceQuery)->where('order_type', 'Takeaway')->sum('total_amount');
        $takeawayCount = (clone $salesSourceQuery)->where('order_type', 'Takeaway')->count();

        // Revenue by Payment / Billing Mode
        $roomFolioRevenue = (clone $salesSourceQuery)->where('billing_type', 'Charged to Room Folio')->sum('total_amount');
        $cashRevenue = (clone $salesSourceQuery)->where('billing_type', 'Cash Paid')->sum('total_amount');
        $upiCardRevenue = (clone $salesSourceQuery)->whereIn('billing_type', ['Digital UPI / Card Paid', 'UPI / Online', 'Card Paid'])->sum('total_amount');

        // 3. Item-wise sales breakdown (Top selling dishes)
        $matchingOrderIds = (clone $baseQuery)->where('status', '!=', 'Cancelled')->pluck('id');
        $itemSales = PosOrderItem::whereIn('pos_order_id', $matchingOrderIds)
            ->selectRaw('item_name, SUM(quantity) as total_qty, AVG(unit_price) as avg_price, SUM(line_total) as total_revenue, COUNT(DISTINCT pos_order_id) as order_count')
            ->groupBy('item_name')
            ->orderByDesc('total_revenue')
            ->get();

        // 4. Table-wise Revenue Breakdown
        $tableBreakdown = (clone $baseQuery)->where('status', '!=', 'Cancelled')
            ->where(function($q) {
                $q->whereNotNull('table_id')->orWhereNotNull('table_number');
            })
            ->selectRaw('COALESCE(table_number, "N/A") as tbl_num, table_id, COUNT(id) as orders_count, SUM(CASE WHEN is_kot = 0 THEN total_amount ELSE 0 END) as total_revenue, SUM(CASE WHEN is_kot = 0 THEN subtotal ELSE 0 END) as total_subtotal')
            ->groupBy('table_id', 'tbl_num')
            ->orderByDesc('total_revenue')
            ->get();

        // 5. Room-wise Revenue Breakdown
        $roomBreakdown = (clone $baseQuery)->where('status', '!=', 'Cancelled')
            ->where(function($q) {
                $q->whereNotNull('room_id')->orWhereNotNull('room_number');
            })
            ->selectRaw('COALESCE(room_number, "N/A") as rm_num, room_id, COUNT(id) as orders_count, SUM(CASE WHEN is_kot = 0 THEN total_amount ELSE 0 END) as total_revenue, SUM(CASE WHEN is_kot = 0 THEN discount_amount ELSE 0 END) as total_discount')
            ->groupBy('room_id', 'rm_num')
            ->orderByDesc('total_revenue')
            ->get();

        // 6. Payment Modes Breakdown
        $paymentBreakdown = (clone $salesSourceQuery)
            ->selectRaw('COALESCE(billing_type, "Unspecified") as mode, COUNT(id) as count, SUM(total_amount) as total_amount')
            ->groupBy('mode')
            ->orderByDesc('total_amount')
            ->get();

        // 7. Paginated Orders List
        if ($perPage === 'all') {
            $orders = (clone $baseQuery)->with(['items', 'room', 'booking.guest', 'tableManage', 'parentOrder'])->latest()->paginate(1000)->withQueryString();
        } else {
            $perPage = (int)$perPage > 0 ? (int)$perPage : 25;
            $orders = (clone $baseQuery)->with(['items', 'room', 'booking.guest', 'tableManage', 'parentOrder'])->latest()->paginate($perPage)->withQueryString();
        }

        // Dropdowns data
        $tablesList = TableManage::orderBy('id', 'asc')->get();
        $roomsList = Room::orderBy('room_number')->get();

        return view('pos.reports', compact(
            'orders',
            'totalOrdersCount',
            'masterBillsCount',
            'kotCount',
            'totalRevenue',
            'totalSubtotal',
            'totalDiscounts',
            'totalTax',
            'roomDiningRevenue',
            'roomDiningCount',
            'tableDineInRevenue',
            'tableDineInCount',
            'takeawayRevenue',
            'takeawayCount',
            'roomFolioRevenue',
            'cashRevenue',
            'upiCardRevenue',
            'itemSales',
            'tableBreakdown',
            'roomBreakdown',
            'paymentBreakdown',
            'tablesList',
            'roomsList',
            'dateFilter',
            'startDate',
            'endDate',
            'tableId',
            'roomId',
            'orderType',
            'billingType',
            'nature',
            'search',
            'perPage'
        ));
    }

    /**
     * Store and process a POS Order or KOT Ticket.
     * 
     * Scenarios supported:
     * 1. Room Dining: Direct immediate bill. No multiple KOTs needed.
     * 2. Table Dine-in: Can punch multiple KOTs during dining session. Table marked booked.
     * 3. Takeaway with Table: Can punch multiple KOTs during dining session. Table marked booked.
     */
    public function storeOrder(Request $request)
    {
        $validated = $request->validate([
            'order_type' => 'required|in:Room Dining,Table Dine-in,Takeaway',
            'action' => 'nullable|in:kot,bill',
            'is_kot' => 'nullable|boolean',
            'room_id' => 'nullable|exists:rooms,id',
            'table_number' => 'nullable|string|max:150',
            'table_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'customer_gstin' => 'nullable|string|max:30',
            'billing_type' => 'nullable|in:Charged to Room Folio,Cash Paid,Digital UPI / Card Paid,Pending Settlement',
            'special_instructions' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.pos_item_id' => 'nullable|exists:pos_items,id',
            'items.*.name' => 'required|string|max:255',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.instructions' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $isRoomDining = ($validated['order_type'] === 'Room Dining');
            
            // For Room Dining: Always a direct Bill (Scenario 1)
            // For Table Dine-in & Takeaway: Default to KOT if action is 'kot' or is_kot flag set, or if not specified
            $isKot = false;
            if ($isRoomDining) {
                $isKot = false;
            } else {
                if ($request->has('is_kot')) {
                    $isKot = filter_var($request->input('is_kot'), FILTER_VALIDATE_BOOLEAN);
                } elseif ($request->input('action') === 'kot') {
                    $isKot = true;
                } else {
                    // If no explicit billing type provided or billing type is Pending Settlement, it's a KOT
                    $isKot = empty($validated['billing_type']) || $validated['billing_type'] === 'Pending Settlement';
                }
            }

            $billingType = $isKot ? 'Pending Settlement' : ($validated['billing_type'] ?? ($isRoomDining ? 'Charged to Room Folio' : 'Cash Paid'));

            $room = null;
            $booking = null;
            $roomNumber = null;
            $customerName = $validated['customer_name'] ?? ($isRoomDining ? 'Room Guest' : 'Walk-in Guest');

            // Manage table record & string
            $tableRecord = null;
            $finalTableString = null;
            if (!empty($validated['table_id'] ?? $request->input('table_id'))) {
                $tableRecord = TableManage::find($validated['table_id'] ?? $request->input('table_id'));
            }
            if (!$tableRecord && !empty($validated['table_number'])) {
                $rawTable = trim($validated['table_number']);
                $tableRecord = TableManage::where('table_number', $rawTable)
                    ->orWhere(DB::raw("CONCAT(table_number, ' (', table_name, ')')"), $rawTable)
                    ->orWhere(DB::raw("CONCAT(table_number, ' - ', table_name)"), $rawTable)
                    ->first();
            }

            if ($tableRecord) {
                $finalTableString = $tableRecord->table_number . ' (' . $tableRecord->table_name . ')';
                // Mark table as booked when KOT or order is placed
                $tableRecord->update(['status' => 'booked']);
            } elseif (!empty($validated['table_number'])) {
                $finalTableString = trim($validated['table_number']);
            }

            // If table has existing active KOTs, inherit room / guest if not supplied
            if ($tableRecord && empty($validated['room_id'])) {
                $existingActiveKot = PosOrder::where('table_id', $tableRecord->id)
                    ->where('is_kot', true)
                    ->whereNull('parent_order_id')
                    ->where('status', '!=', 'Cancelled')
                    ->where('payment_status', 'Pending')
                    ->latest()
                    ->first();

                if ($existingActiveKot) {
                    if ($existingActiveKot->room_id) {
                        $validated['room_id'] = $existingActiveKot->room_id;
                    }
                    if ($existingActiveKot->customer_name && $customerName === 'Walk-in Guest') {
                        $customerName = $existingActiveKot->customer_name;
                    }
                }
            }

            // Room lookup if provided
            if (!empty($validated['room_id'])) {
                $room = Room::with(['bookings' => function ($q) {
                    $q->whereIn('status', ['Checked In', 'Stay Over'])
                      ->with(['guest', 'primaryBooking.guest'])
                      ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
                      ->latest('id');
                }])->find($validated['room_id']);

                if ($room) {
                    $roomNumber = $room->room_number;
                    $booking = $room->bookings->first(function ($b) {
                        return is_null($b->primary_booking_id);
                    }) ?? $room->bookings->first() ?? $room->activeBooking;

                    if ($booking) {
                        $primaryGuest = $booking->primaryBooking?->guest ?? $booking->guest;
                        if ($primaryGuest) {
                            $customerName = $primaryGuest->guest_name;
                        }
                    }
                }
            }

            if ($validated['order_type'] === 'Table Dine-in' && ($customerName === 'Walk-in Guest' || empty($customerName)) && $finalTableString) {
                $customerName = $finalTableString . ' Guest';
            }

            // Subtotal calculation
            $subtotal = 0;
            foreach ($validated['items'] as $item) {
                $subtotal += ($item['price'] * $item['quantity']);
            }

            // Company Restaurant Food Discount calculation
            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            if ($booking) {
                $primaryB = $booking->primaryBooking ?? $booking;
                $foodDiscType = $booking->food_discount ?? $primaryB->food_discount;
                $foodDiscVal = (float)($booking->food_value ?? ($primaryB->food_value ?? 0));
                $comp = $booking->company ?? $primaryB->company;
                if ($foodDiscVal <= 0 && $comp) {
                    $foodDiscType = $comp->food_discount ?? 'percentage';
                    $foodDiscVal = (float)($comp->food_value ?? 0);
                }

                if ($foodDiscVal > 0) {
                    // For Room Folio charges or room-attached KOTs, corporate food discount is evaluated on the OVERALL food total
                    // at Room Folio / Settlement so that solid fixed amounts are applied only once across the stay.
                    if (!empty($room) || !empty($validated['room_id']) || $billingType === 'Charged to Room Folio') {
                        $discountAmount = 0.0;
                    } else {
                        if ($foodDiscType === 'amount') {
                            $discountAmount = min($subtotal, $foodDiscVal);
                        } else {
                            $discountAmount = round($subtotal * ($foodDiscVal / 100), 2);
                        }
                    }
                }
            }

            $taxableSubtotal = max(0, $subtotal - $discountAmount);
            $taxRate = (float) AppSetting::get('default_gst_pos', 5.00);
            $taxAmount = round($taxableSubtotal * ($taxRate / 100), 2);
            $totalAmount = round($taxableSubtotal + $taxAmount, 2);

            // Determine KOT sequence for this table
            $kotSequence = 1;
            if ($tableRecord) {
                $prevKotsCount = PosOrder::where('table_id', $tableRecord->id)
                    ->where('is_kot', true)
                    ->whereNull('parent_order_id')
                    ->where('status', '!=', 'Cancelled')
                    ->count();
                $kotSequence = $prevKotsCount + 1;
            }

            // Reference numbers
            if ($isKot) {
                $orderNumber = $this->generateUniqueKotNumber();
                $billingType = 'Pending Settlement';
                $paymentStatus = 'Pending';
                $status = 'In Kitchen';
            } else {
                $billSuffix = $isRoomDining ? 'RMF' : 'RF';
                $orderNumber = $this->generateUniqueBillNumber($billSuffix);
                $billingType = $validated['billing_type'] ?? 'Cash Paid';
                $paymentStatus = match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Cash Paid', 'Digital UPI / Card Paid' => 'Paid',
                    default => 'Pending',
                };
                $status = 'In Kitchen';
            }

            // Sync to room_service_orders ONLY for direct Bills (not intermediate KOTs)
            $roomServiceOrderId = null;
            if (!$isKot && $room && $booking) {
                $rsOrderSequence = RoomServiceOrder::count() + 1;
                $rsOrderNumber = 'ORD-' . date('Y') . '-' . str_pad($rsOrderSequence, 4, '0', STR_PAD_LEFT);

                $rsPaymentStatus = match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Cash Paid' => 'Paid via Cash',
                    'Digital UPI / Card Paid' => 'Paid via UPI/Card',
                    default => 'Paid',
                };

                $rsOrderStatus = ($billingType === 'Charged to Room Folio') ? 'Preparing' : 'Completed';

                $instructionsNote = ($billingType === 'Charged to Room Folio')
                    ? 'POS Dining (Folio): '
                    : 'POS Dining (' . $billingType . ' - Settled on Spot): ';
                $instructionsNote .= (!empty($finalTableString) ? '[' . $finalTableString . '] ' : '') . ($validated['special_instructions'] ?? 'None');

                if ($discountAmount > 0) {
                    $discLabel = ($foodDiscType === 'amount') ? '₹' . number_format($foodDiscVal, 2) : $foodDiscVal . '%';
                    $instructionsNote .= " [Food Discount: {$discLabel} (-₹" . number_format($discountAmount, 2) . ")]";
                }

                // Check Company Food Advance for folio charges
                $foodAdvImpact = null;
                if ($billingType === 'Charged to Room Folio') {
                    $foodAdvImpact = FoodAdvanceService::calculateOrderImpact($booking, $taxableSubtotal);
                    if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                        $taxRate = $foodAdvImpact['gst_rate'];
                        $taxAmount = $foodAdvImpact['gst_amount'];
                        $totalAmount = round($taxableSubtotal + $taxAmount, 2);
                        if ($foodAdvImpact['excess_amount'] > 0) {
                            $instructionsNote .= " [Food Advance: ₹" . number_format($foodAdvImpact['covered_amount'], 2) . " covered | Excess: ₹" . number_format($foodAdvImpact['charged_total'], 2) . " Folio Due]";
                        } else {
                            $instructionsNote .= " [Food Advance: ₹" . number_format($foodAdvImpact['covered_amount'], 2) . " cut | 100% Covered]";
                        }
                    }
                }

                $rsOrder = RoomServiceOrder::create([
                    'order_number' => $rsOrderNumber,
                    'room_id' => $room->id,
                    'booking_id' => $booking->id,
                    'guest_name' => $customerName,
                    'room_number' => $roomNumber,
                    'table_number' => $finalTableString,
                    'customer_gstin' => $validated['customer_gstin'] ?? $request->input('customer_gstin') ?? null,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                    'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                    'discount_amount' => $discountAmount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'payment_status' => $rsPaymentStatus,
                    'order_status' => $rsOrderStatus,
                    'special_instructions' => $instructionsNote,
                    'served_by' => 'POS Cashier',
                ]);

                foreach ($validated['items'] as $it) {
                    RoomServiceOrderItem::create([
                        'room_service_order_id' => $rsOrder->id,
                        'hotel_service_id' => null,
                        'item_name' => $it['name'],
                        'unit_price' => $it['price'],
                        'quantity' => $it['quantity'],
                        'line_total' => $it['price'] * $it['quantity'],
                        'instructions' => $it['instructions'] ?? null,
                    ]);
                }

                $roomServiceOrderId = $rsOrder->id;
            }

            // Create Master POS Order / KOT Ticket
            $posOrder = PosOrder::create([
                'order_number' => $orderNumber,
                'order_type' => $validated['order_type'],
                'is_kot' => $isKot,
                'kot_number' => $isKot ? $orderNumber : null,
                'kot_sequence' => $kotSequence,
                'table_number' => $finalTableString,
                'table_id' => $tableRecord?->id,
                'room_id' => $room?->id,
                'booking_id' => $booking?->id,
                'customer_name' => $customerName,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_gstin' => $validated['customer_gstin'] ?? $request->input('customer_gstin') ?? null,
                'room_number' => $roomNumber,
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                'discount_amount' => $discountAmount,
                'tax_percentage' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'billing_type' => $billingType,
                'payment_status' => $paymentStatus,
                'status' => $status,
                'server_name' => 'Debashis Roy (Cashier)',
                'special_instructions' => $validated['special_instructions'] ?? null,
                'room_service_order_id' => $roomServiceOrderId,
            ]);

            // Save line items & automatically deduct restaurant kitchen store stock!
            foreach ($validated['items'] as $item) {
                PosOrderItem::create([
                    'pos_order_id' => $posOrder->id,
                    'pos_item_id' => $item['pos_item_id'] ?? null,
                    'item_name' => $item['name'],
                    'unit_price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['price'] * $item['quantity'],
                    'instructions' => $item['instructions'] ?? null,
                ]);

                // Direct Kitchen Store Deduction (Plates and Raw Ingredients)
                if (!empty($item['pos_item_id'])) {
                    $posDish = PosItem::lockForUpdate()->find($item['pos_item_id']);
                    if ($posDish) {
                        $platesBefore = $posDish->available_plates;
                        $platesOrdered = (int) $item['quantity'];
                        $platesAfter = max(0, $platesBefore - $platesOrdered);

                        $posDish->available_plates = $platesAfter;
                        if ($platesAfter <= 0) {
                            $posDish->status = 'Out of Stock';
                        }

                        // Deduct raw ingredient stock proportionally if configured
                        if ($posDish->ingredient_name && $posDish->per_plate_qty > 0) {
                            $rawUnit = strtolower($posDish->raw_stock_unit);
                            $plateUnit = strtolower($posDish->per_plate_unit);
                            $perPlate = (float) $posDish->per_plate_qty;

                            if (in_array($rawUnit, ['kg', 'kgs']) && in_array($plateUnit, ['gm', 'g', 'grams'])) {
                                $rawUsed = ($perPlate * $platesOrdered) / 1000;
                            } elseif (in_array($rawUnit, ['liter', 'liters', 'l']) && in_array($plateUnit, ['ml'])) {
                                $rawUsed = ($perPlate * $platesOrdered) / 1000;
                            } else {
                                $rawUsed = $perPlate * $platesOrdered;
                            }
                            $posDish->raw_stock_qty = max(0, round($posDish->raw_stock_qty - $rawUsed, 2));
                        }

                        $posDish->save();

                        StoreMovement::create([
                            'pos_item_id' => $posDish->id,
                            'type' => 'OUT',
                            'quantity' => $platesOrdered,
                            'stock_before' => $platesBefore,
                            'stock_after' => $platesAfter,
                            'reference_no' => $orderNumber,
                            'issued_to_department' => 'Restaurant Dining / Room Service',
                            'remarks' => "Order #{$orderNumber}: {$item['name']} ({$platesOrdered} plates. Remaining: {$platesAfter} plates)",
                            'performed_by' => 'POS Auto Kitchen Deduction',
                        ]);

                        // Automatically deduct raw StoreItem ingredient stock in real-time
                        $posDish->load('ingredients.storeItem', 'storeItem');
                        if ($posDish->ingredients && $posDish->ingredients->isNotEmpty()) {
                            foreach ($posDish->ingredients as $recipe) {
                                $stItem = $recipe->storeItem;
                                if ($stItem && $recipe->quantity_per_plate > 0) {
                                    $stItemLocked = StoreItem::lockForUpdate()->find($stItem->id);
                                    if ($stItemLocked) {
                                        $stockBefore = (float) $stItemLocked->current_stock;
                                        $deductQty = round($recipe->quantity_per_plate * $platesOrdered, 3);
                                        $stockAfter = max(0, round($stockBefore - $deductQty, 3));

                                        $stItemLocked->current_stock = $stockAfter;
                                        if ($stockAfter <= 0) {
                                            $stItemLocked->status = 'Out of Stock';
                                        } elseif ($stockAfter <= $stItemLocked->min_threshold) {
                                            $stItemLocked->status = 'Low Stock Alert';
                                        }
                                        $stItemLocked->save();

                                        StoreMovement::create([
                                            'store_item_id' => $stItemLocked->id,
                                            'pos_item_id' => $posDish->id,
                                            'type' => 'OUT',
                                            'quantity' => $deductQty,
                                            'stock_before' => $stockBefore,
                                            'stock_after' => $stockAfter,
                                            'reference_no' => $orderNumber,
                                            'issued_to_department' => 'Kitchen Food Production',
                                            'remarks' => "Order #{$orderNumber}: Prepared {$platesOrdered} plates of '{$posDish->name}' - Deducted {$deductQty} {$stItemLocked->unit} of {$stItemLocked->name} (Balance: {$stockAfter} {$stItemLocked->unit})",
                                            'performed_by' => 'POS Auto Kitchen Deduction',
                                        ]);
                                    }
                                }
                            }
                        } elseif ($posDish->storeItem) {
                            $stItemLocked = StoreItem::lockForUpdate()->find($posDish->storeItem->id);
                            if ($stItemLocked) {
                                $stockBefore = (float) $stItemLocked->current_stock;
                                $platesPerUnit = (float)($stItemLocked->plates_per_unit ?: 1.0);
                                $deductQty = round($platesOrdered / $platesPerUnit, 3);
                                $stockAfter = max(0, round($stockBefore - $deductQty, 3));

                                $stItemLocked->current_stock = $stockAfter;
                                if ($stockAfter <= 0) {
                                    $stItemLocked->status = 'Out of Stock';
                                } elseif ($stockAfter <= $stItemLocked->min_threshold) {
                                    $stItemLocked->status = 'Low Stock Alert';
                                }
                                $stItemLocked->save();

                                StoreMovement::create([
                                    'store_item_id' => $stItemLocked->id,
                                    'pos_item_id' => $posDish->id,
                                    'type' => 'OUT',
                                    'quantity' => $deductQty,
                                    'stock_before' => $stockBefore,
                                    'stock_after' => $stockAfter,
                                    'reference_no' => $orderNumber,
                                    'issued_to_department' => 'Kitchen Food Production',
                                    'remarks' => "Order #{$orderNumber}: Served {$platesOrdered} plates of '{$posDish->name}' - Deducted {$deductQty} {$stItemLocked->unit} of {$stItemLocked->name} (Balance: {$stockAfter} {$stItemLocked->unit})",
                                    'performed_by' => 'POS Auto Kitchen Deduction',
                                ]);
                            }
                        }
                    }
                }
            }

            $posOrder->load(['items', 'room', 'booking.guest', 'tableManage']);

            $successMsg = '';
            if ($isKot) {
                $destName = $finalTableString ?: ($roomNumber ? "Room {$roomNumber}" : 'Kitchen');
                $successMsg = "KOT #{$kotSequence} ({$orderNumber}) successfully sent to Kitchen for {$destName}!";
            } elseif ($billingType === 'Charged to Room Folio') {
                $successMsg = "Charge of ₹" . number_format($totalAmount, 2) . " successfully posted to Room {$roomNumber} Folio! Outstanding balance updated.";
            } elseif ($validated['order_type'] === 'Takeaway') {
                $successMsg = "Takeaway Order {$orderNumber} (₹" . number_format($totalAmount, 2) . ") successfully placed and settled via {$billingType} for {$customerName}!";
            } else {
                $successMsg = $room
                    ? "Order {$orderNumber} (₹" . number_format($totalAmount, 2) . ") settled via {$billingType} and recorded under Room {$roomNumber} ({$customerName})!"
                    : "Order {$orderNumber} successfully placed and settled via {$billingType}!";
            }

            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'order' => $posOrder,
                'is_kot' => $isKot,
                'kot_sequence' => $kotSequence,
                'table_id' => $tableRecord?->id,
                'tableSessions' => $this->buildTableSessionsMap(),
            ]);
        });
    }

    /**
     * Get active session details for a table (all pending KOTs, items, running total, room info).
     */
    public function getTableSession(TableManage $table)
    {
        $allTables = TableManage::where('id', $table->id)
            ->with(['activeKots' => function ($q) {
                $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
            }])->get();

        $sessions = $this->buildTableSessionsMap($allTables);

        if (!isset($sessions[$table->id])) {
            return response()->json([
                'success' => true,
                'has_active_session' => false,
                'table' => $table,
            ]);
        }

        $sess = $sessions[$table->id];

        return response()->json([
            'success' => true,
            'has_active_session' => true,
            'table' => $table,
            'order_type' => $sess['order_type'],
            'room_id' => $sess['room_id'],
            'room_number' => $sess['room_number'],
            'customer_name' => $sess['customer_name'],
            'customer_phone' => $sess['customer_phone'],
            'customer_gstin' => $sess['customer_gstin'],
            'kots_count' => $sess['kots_count'],
            'kots' => $sess['kots'],
            'raw_items' => $sess['raw_items'],
            'consolidated_items' => $sess['consolidated_items'],
            'subtotal' => $sess['subtotal'],
            'gst_rate' => $sess['gst_rate'],
            'tax_amount' => $sess['tax_amount'],
            'total_amount' => $sess['total_amount'],
            'session' => $sess,
        ]);
    }

    /**
     * Settle an active table dining session into a Single Consolidated Final Bill.
     * 
     * Requirements:
     * - "Table Dine-in" (Room attached):
     *   3 options: Room attach (unpaid folio), Cash (paid on spot), UPI (paid on spot).
     *   All 3 attach to room records (unpaid or paid).
     * - "Take Away" (Outside guests):
     *   2 options: Cash (paid), UPI (paid).
     * - Bill contains all items ordered across all KOTs.
     * - Table status set to available.
     */
    public function settleTableBill(Request $request, TableManage $table)
    {
        $validated = $request->validate([
            'billing_type' => 'required|in:Charged to Room Folio,Cash Paid,Digital UPI / Card Paid',
            'customer_gstin' => 'nullable|string|max:30',
            'special_instructions' => 'nullable|string|max:500',
        ]);

        return DB::transaction(function () use ($validated, $table, $request) {
            $activeKots = PosOrder::where('table_id', $table->id)
                ->where('is_kot', true)
                ->whereNull('parent_order_id')
                ->where('status', '!=', 'Cancelled')
                ->where('payment_status', 'Pending')
                ->with(['items', 'room', 'booking.guest'])
                ->orderBy('id', 'asc')
                ->get();

            if ($activeKots->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => "No active running KOTs found on Table {$table->table_number} ({$table->table_name}).",
                ], 422);
            }

            $firstKot = $activeKots->first();
            $orderType = $firstKot->order_type;
            $roomId = $firstKot->room_id;
            $bookingId = $firstKot->booking_id;
            $customerName = $firstKot->customer_name;
            $customerPhone = $firstKot->customer_phone;
            $customerGstin = $validated['customer_gstin'] ?? $request->input('customer_gstin') ?? $firstKot->customer_gstin ?? null;
            $roomNumber = $firstKot->room_number;
            $finalTableString = $table->table_number . ' (' . $table->table_name . ')';

            // Validate billing choice: Room Attach is only allowed if room/booking exists
            if ($validated['billing_type'] === 'Charged to Room Folio' && !$roomId) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot attach bill to Room Folio because no room was linked to this table! Please choose Cash or UPI.",
                ], 422);
            }

            // Consolidate all items across all active KOTs
            $consolidatedMap = [];
            $subtotal = 0;

            foreach ($activeKots as $k) {
                foreach ($k->items as $it) {
                    $lineTotal = (float) $it->line_total;
                    $subtotal += $lineTotal;

                    $key = $it->item_name . '_' . (float)$it->unit_price;
                    if (!isset($consolidatedMap[$key])) {
                        $consolidatedMap[$key] = [
                            'pos_item_id' => $it->pos_item_id,
                            'name' => $it->item_name,
                            'price' => (float)$it->unit_price,
                            'quantity' => 0,
                            'line_total' => 0.0,
                            'instructions' => $it->instructions,
                        ];
                    }
                    $consolidatedMap[$key]['quantity'] += (int)$it->quantity;
                    $consolidatedMap[$key]['line_total'] += $lineTotal;
                }
            }

            $consolidatedItems = array_values($consolidatedMap);

            // Taxes and Food Advance impact
            $room = $roomId ? Room::find($roomId) : null;
            $booking = $bookingId ? Booking::find($bookingId) : null;
            $billingType = $validated['billing_type'];

            // Company Restaurant Food Discount calculation
            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            if ($booking) {
                $primaryB = $booking->primaryBooking ?? $booking;
                $foodDiscType = $booking->food_discount ?? $primaryB->food_discount;
                $foodDiscVal = (float)($booking->food_value ?? ($primaryB->food_value ?? 0));
                $comp = $booking->company ?? $primaryB->company;
                if ($foodDiscVal <= 0 && $comp) {
                    $foodDiscType = $comp->food_discount ?? 'percentage';
                    $foodDiscVal = (float)($comp->food_value ?? 0);
                }

                if ($foodDiscVal > 0) {
                    // For Room Folio charges or room-attached KOTs, corporate food discount is evaluated on the OVERALL food total
                    // at Room Folio / Settlement so that solid fixed amounts are applied only once across the stay.
                    if (!empty($room) || !empty($validated['room_id']) || $billingType === 'Charged to Room Folio') {
                        $discountAmount = 0.0;
                    } else {
                        if ($foodDiscType === 'amount') {
                            $discountAmount = min($subtotal, $foodDiscVal);
                        } else {
                            $discountAmount = round($subtotal * ($foodDiscVal / 100), 2);
                        }
                    }
                }
            }

            $taxableSubtotal = max(0, $subtotal - $discountAmount);
            $taxRate = (float) AppSetting::get('default_gst_pos', 5.00);
            $taxAmount = round($taxableSubtotal * ($taxRate / 100), 2);
            $totalAmount = round($taxableSubtotal + $taxAmount, 2);

            $foodAdvImpact = null;
            $advanceCoveredAmount = 0.00;
            $folioChargedAmount = $totalAmount;

            if ($validated['billing_type'] === 'Charged to Room Folio' && $booking) {
                $foodAdvImpact = FoodAdvanceService::calculateOrderImpact($booking, $taxableSubtotal);
                if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                    $taxRate = $foodAdvImpact['gst_rate'];
                    $taxAmount = $foodAdvImpact['gst_amount'];
                    $totalAmount = round($taxableSubtotal + $taxAmount, 2);
                    $advanceCoveredAmount = $foodAdvImpact['covered_amount'];
                    $folioChargedAmount = $foodAdvImpact['charged_total'];
                }
            }

            // Master Bill Number: POS-YYYYMMDD-XXXX
            $billSuffix = ($orderType === 'Room Dining') ? 'RMF' : 'RF';
            $billNumber = $this->generateUniqueBillNumber($billSuffix);

            $paymentStatus = match ($validated['billing_type']) {
                'Charged to Room Folio' => 'Charged to Room Folio',
                'Cash Paid', 'Digital UPI / Card Paid' => 'Paid',
                default => 'Pending',
            };

            // Synchronize with room_service_orders if room & booking exist
            $roomServiceOrderId = null;
            if ($room && $booking) {
                $rsOrderSequence = RoomServiceOrder::count() + 1;
                $rsOrderNumber = 'ORD-' . date('Y') . '-' . str_pad($rsOrderSequence, 4, '0', STR_PAD_LEFT);

                $rsPaymentStatus = match ($validated['billing_type']) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Cash Paid' => 'Paid via Cash',
                    'Digital UPI / Card Paid' => 'Paid via UPI/Card',
                    default => 'Paid',
                };

                $rsOrderStatus = ($validated['billing_type'] === 'Charged to Room Folio') ? 'Delivered' : 'Completed';

                $instructionsNote = ($validated['billing_type'] === 'Charged to Room Folio')
                    ? 'POS Dine-in Final Bill (Folio - ' . $activeKots->count() . ' KOTs Combined): '
                    : 'POS Dine-in Final Bill (' . $validated['billing_type'] . ' - Settled on Spot): ';
                $instructionsNote .= '[' . $finalTableString . '] ' . ($validated['special_instructions'] ?? 'None');

                if ($discountAmount > 0) {
                    $discLabel = ($foodDiscType === 'amount') ? '₹' . number_format($foodDiscVal, 2) : $foodDiscVal . '%';
                    $instructionsNote .= " [Food Discount: {$discLabel} (-₹" . number_format($discountAmount, 2) . ")]";
                }

                if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                    if ($foodAdvImpact['excess_amount'] > 0) {
                        $instructionsNote .= " [Food Advance: ₹" . number_format($advanceCoveredAmount, 2) . " cut | Excess: ₹" . number_format($foodAdvImpact['excess_amount'], 2) . " + CGST 2.5% + SGST 2.5% = ₹" . number_format($folioChargedAmount, 2) . " Folio Due]";
                    } else {
                        $instructionsNote .= " [Food Advance: ₹" . number_format($advanceCoveredAmount, 2) . " cut | 100% Covered (Net Folio: ₹0.00)]";
                    }
                }

                $rsOrder = RoomServiceOrder::create([
                    'order_number' => $rsOrderNumber,
                    'room_id' => $room->id,
                    'booking_id' => $booking->id,
                    'guest_name' => $customerName,
                    'room_number' => $roomNumber,
                    'table_number' => $finalTableString,
                    'customer_gstin' => $validated['customer_gstin'] ?? $request->input('customer_gstin') ?? null,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                    'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                    'discount_amount' => $discountAmount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'payment_status' => $rsPaymentStatus,
                    'order_status' => $rsOrderStatus,
                    'special_instructions' => $instructionsNote,
                    'served_by' => 'POS Cashier',
                ]);

                foreach ($consolidatedItems as $ci) {
                    RoomServiceOrderItem::create([
                        'room_service_order_id' => $rsOrder->id,
                        'hotel_service_id' => null,
                        'item_name' => $ci['name'],
                        'unit_price' => $ci['price'],
                        'quantity' => $ci['quantity'],
                        'line_total' => $ci['line_total'],
                        'instructions' => $ci['instructions'] ?? null,
                    ]);
                }

                $roomServiceOrderId = $rsOrder->id;
            }

            // Create Master Final Bill PosOrder
            $masterBill = PosOrder::create([
                'order_number' => $billNumber,
                'order_type' => $orderType,
                'is_kot' => false,
                'kot_number' => null,
                'kot_sequence' => 1,
                'table_number' => $finalTableString,
                'table_id' => $table->id,
                'room_id' => $roomId,
                'booking_id' => $bookingId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_gstin' => $customerGstin,
                'room_number' => $roomNumber,
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                'discount_amount' => $discountAmount,
                'tax_percentage' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'billing_type' => $validated['billing_type'],
                'payment_status' => $paymentStatus,
                'status' => 'Completed',
                'server_name' => 'Debashis Roy (Cashier)',
                'special_instructions' => $validated['special_instructions'] ?? ("Consolidated bill for {$activeKots->count()} KOTs"),
                'room_service_order_id' => $roomServiceOrderId,
            ]);

            // Save consolidated line items
            foreach ($consolidatedItems as $ci) {
                PosOrderItem::create([
                    'pos_order_id' => $masterBill->id,
                    'pos_item_id' => $ci['pos_item_id'] ?? null,
                    'item_name' => $ci['name'],
                    'unit_price' => $ci['price'],
                    'quantity' => $ci['quantity'],
                    'line_total' => $ci['line_total'],
                    'instructions' => $ci['instructions'] ?? null,
                ]);
            }

            // Mark all active KOTs as settled and linked to this Master Bill
            foreach ($activeKots as $kot) {
                $kot->update([
                    'parent_order_id' => $masterBill->id,
                    'payment_status' => 'Settled',
                    'status' => 'Completed',
                ]);
            }

            // Free table: set status to available
            $table->update(['status' => 'available']);

            $masterBill->load(['items', 'room', 'booking.guest', 'tableManage']);

            $successMsg = '';
            if ($validated['billing_type'] === 'Charged to Room Folio') {
                $successMsg = "Table {$table->table_number} Bill of ₹" . number_format($totalAmount, 2) . " successfully posted to Room {$roomNumber} Folio! Table is now Available.";
            } else {
                $successMsg = $room
                    ? "Table {$table->table_number} Bill of ₹" . number_format($totalAmount, 2) . " settled via {$validated['billing_type']} and recorded under Room {$roomNumber}! Table is now Available."
                    : "Table {$table->table_number} Bill of ₹" . number_format($totalAmount, 2) . " successfully settled via {$validated['billing_type']}! Table is now Available.";
            }

            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'bill' => $masterBill,
                'table' => $table,
                'kots_count' => $activeKots->count(),
                'tableSessions' => $this->buildTableSessionsMap(),
            ]);
        });
    }

    /**
     * Get order details for KOT ticket and thermal print slip.
     */
    public function getOrderDetails(PosOrder $order)
    {
        $order->load(['items', 'room', 'booking.guest', 'tableManage', 'kotOrders.items']);
        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }

    /**
     * Update order status (In Kitchen, Completed, Cancelled).
     */
    public function updateOrderStatus(Request $request, PosOrder $order)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:Received,In Kitchen,Completed,Cancelled',
            ]);

            $order->update(['status' => $validated['status']]);

            // Sync to room service order if applicable
            if ($order->room_service_order_id && $order->roomServiceOrder) {
                $rsStatus = match ($validated['status']) {
                    'In Kitchen' => 'Preparing',
                    'Completed' => 'Delivered',
                    'Cancelled' => 'Cancelled',
                    default => 'Received',
                };
                $order->roomServiceOrder->update(['order_status' => $rsStatus]);
            }

            return response()->json([
                'success' => true,
                'message' => "Order #{$order->order_number} status updated to {$validated['status']}.",
                'status' => $order->status,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('POS updateOrderStatus error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all tables list for POS Table Manage modal.
     */
    public function getTablesList()
    {
        $tables = TableManage::with(['activeKots.items', 'activeKots.room', 'activeKots.booking.guest'])
            ->orderBy('id', 'asc')
            ->get();
        $available = TableManage::where('status', 'available')->orderBy('id', 'asc')->get();

        return response()->json([
            'success' => true,
            'tables' => $tables,
            'availableTables' => $available,
        ]);
    }

    /**
     * Update table status (e.g. booked to available, or available to booked).
     */
    public function updateTableStatus(Request $request, TableManage $table)
    {
        $validated = $request->validate([
            'status' => 'required|in:available,booked,inactive',
        ]);

        $status = $validated['status'];

        $table->update([
            'status' => $status,
        ]);

        $allTables = TableManage::with(['activeKots.items', 'activeKots.room', 'activeKots.booking.guest'])
            ->orderBy('id', 'asc')
            ->get();
        $availableTables = TableManage::where('status', 'available')->orderBy('id', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => "Table {$table->table_number} ({$table->table_name}) status changed to " . ucfirst($status) . ".",
            'table' => $table,
            'tables' => $allTables,
            'availableTables' => $availableTables,
        ]);
    }

    /**
     * Create new food menu item.
     */
    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'category' => 'required|in:Breakfast,Starters,Main Course,Beverages,Desserts',
            'price' => 'required|numeric|min:0',
            'emoji' => 'nullable|string|max:10',
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:Active,Inactive,Out of Stock',
        ]);

        $item = PosItem::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Menu item added successfully!',
            'item' => $item,
        ]);
    }

    /**
     * Update food menu item.
     */
    public function updateItem(Request $request, PosItem $item)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'category' => 'required|in:Breakfast,Starters,Main Course,Beverages,Desserts',
            'price' => 'required|numeric|min:0',
            'emoji' => 'nullable|string|max:10',
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:Active,Inactive,Out of Stock',
        ]);

        $item->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Menu item updated successfully!',
            'item' => $item,
        ]);
    }

    /**
     * Delete / Deactivate food menu item.
     */
    public function deleteItem(PosItem $item)
    {
        $item->delete();
        return response()->json([
            'success' => true,
            'message' => 'Menu item deleted successfully.',
        ]);
    }

    /**
     * Build structured table active sessions map for the frontend.
     */
    public function buildTableSessionsMap($allTables = null, $defaultGstPos = null): array
    {
        if ($defaultGstPos === null) {
            $defaultGstPos = (float) AppSetting::get('default_gst_pos', 5.00);
        }

        if ($allTables === null) {
            $allTables = TableManage::with(['activeKots' => function ($q) {
                $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
            }])->orderBy('id', 'asc')->get();
        }

        $tableSessions = [];
        foreach ($allTables as $tbl) {
            $kots = $tbl->activeKots;
            if ($kots->isNotEmpty()) {
                $firstKot = $kots->first();
                $allItems = collect();
                $consolidatedMap = [];
                $subtotal = 0;

                foreach ($kots as $k) {
                    foreach ($k->items as $it) {
                        $lineTotal = (float) $it->line_total;
                        $subtotal += $lineTotal;

                        $allItems->push([
                            'id' => $it->id,
                            'pos_item_id' => $it->pos_item_id,
                            'kot_id' => $k->id,
                            'kot_number' => $k->order_number,
                            'item_name' => $it->item_name,
                            'unit_price' => (float)$it->unit_price,
                            'quantity' => (int)$it->quantity,
                            'line_total' => $lineTotal,
                            'instructions' => $it->instructions,
                        ]);

                        $key = $it->item_name . '_' . $it->unit_price;
                        if (!isset($consolidatedMap[$key])) {
                            $consolidatedMap[$key] = [
                                'pos_item_id' => $it->pos_item_id,
                                'item_name' => $it->item_name,
                                'unit_price' => (float)$it->unit_price,
                                'quantity' => 0,
                                'line_total' => 0.0,
                                'instructions' => $it->instructions,
                            ];
                        }
                        $consolidatedMap[$key]['quantity'] += (int)$it->quantity;
                        $consolidatedMap[$key]['line_total'] += $lineTotal;
                    }
                }

                $foodDiscType = null;
                $foodDiscVal = 0.0;
                $discountAmount = 0.0;
                $booking = $firstKot->booking;
                if ($booking) {
                    $primaryB = $booking->primaryBooking ?? $booking;
                    $foodDiscType = $booking->food_discount ?? $primaryB->food_discount;
                    $foodDiscVal = (float)($booking->food_value ?? ($primaryB->food_value ?? 0));
                    $comp = $booking->company ?? $primaryB->company;
                    if ($foodDiscVal <= 0 && $comp) {
                        $foodDiscType = $comp->food_discount ?? 'percentage';
                        $foodDiscVal = (float)($comp->food_value ?? 0);
                    }
                    if ($foodDiscVal > 0) {
                        if (!empty($firstKot->room_id)) {
                            $discountAmount = 0.0; // Applied comprehensively at Room Folio / Settlement
                        } else {
                            if ($foodDiscType === 'amount') {
                                $discountAmount = min($subtotal, $foodDiscVal);
                            } else {
                                $discountAmount = round($subtotal * ($foodDiscVal / 100), 2);
                            }
                        }
                    }
                }

                $taxableSubtotal = max(0, $subtotal - $discountAmount);
                $taxAmount = round($taxableSubtotal * ($defaultGstPos / 100), 2);
                $totalAmount = round($taxableSubtotal + $taxAmount, 2);

                $tableSessions[$tbl->id] = [
                    'table_id' => $tbl->id,
                    'table_number' => $tbl->table_number,
                    'table_name' => $tbl->table_name,
                    'order_type' => $firstKot->order_type,
                    'room_id' => $firstKot->room_id,
                    'room_number' => $firstKot->room_number,
                    'booking_id' => $firstKot->booking_id,
                    'customer_name' => $firstKot->customer_name,
                    'customer_phone' => $firstKot->customer_phone,
                    'customer_gstin' => $firstKot->customer_gstin,
                    'kots_count' => $kots->count(),
                    'kots' => $kots->map(function ($k) {
                        return [
                            'id' => $k->id,
                            'order_number' => $k->order_number,
                            'time' => $k->created_at->format('h:i A'),
                            'items_count' => $k->items->sum('quantity'),
                            'subtotal' => (float)$k->subtotal,
                            'special_instructions' => $k->special_instructions,
                            'items' => $k->items->map(function ($it) {
                                return [
                                    'id' => $it->id,
                                    'pos_item_id' => $it->pos_item_id,
                                    'item_name' => $it->item_name,
                                    'unit_price' => (float)$it->unit_price,
                                    'quantity' => (int)$it->quantity,
                                    'line_total' => (float)$it->line_total,
                                    'instructions' => $it->instructions,
                                ];
                            })->values(),
                        ];
                    })->values(),
                    'raw_items' => $allItems,
                    'consolidated_items' => array_values($consolidatedMap),
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'discount_type' => $foodDiscType,
                    'discount_percentage' => $foodDiscVal,
                    'gst_rate' => $defaultGstPos,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                ];
            }
        }

        return $tableSessions;
    }

    /**
     * Shift active KOTs from one table to another table.
     */
    public function shiftTable(Request $request, TableManage $table)
    {
        $validated = $request->validate([
            'target_table_id' => 'required|exists:table_manages,id',
        ]);

        $targetTableId = (int) $validated['target_table_id'];
        if ($targetTableId === $table->id) {
            return response()->json([
                'success' => false,
                'message' => 'Target table must be different from current table.',
            ], 422);
        }

        $targetTable = TableManage::findOrFail($targetTableId);
        if ($targetTable->status === 'inactive') {
            return response()->json([
                'success' => false,
                'message' => "Target Table {$targetTable->table_number} is inactive.",
            ], 422);
        }

        return DB::transaction(function () use ($table, $targetTable) {
            $activeKots = PosOrder::where('table_id', $table->id)
                ->where('is_kot', true)
                ->whereNull('parent_order_id')
                ->where('status', '!=', 'Cancelled')
                ->where('payment_status', 'Pending')
                ->get();

            if ($activeKots->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => "No active KOTs to shift from Table {$table->table_number}.",
                ], 422);
            }

            $newTableString = $targetTable->table_number . ' (' . $targetTable->table_name . ')';

            foreach ($activeKots as $kot) {
                $kot->update([
                    'table_id' => $targetTable->id,
                    'table_number' => $newTableString,
                ]);

                if ($kot->room_service_order_id && $kot->roomServiceOrder) {
                    $kot->roomServiceOrder->update([
                        'table_number' => $newTableString,
                    ]);
                }
            }

            // Update statuses: old table becomes available, target table becomes booked
            $table->update(['status' => 'available']);
            $targetTable->update(['status' => 'booked']);

            $allTables = TableManage::with(['activeKots' => function ($q) {
                $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
            }])->orderBy('id', 'asc')->get();

            $availableTables = $allTables->where('status', 'available')->values();
            $tableSessions = $this->buildTableSessionsMap($allTables);

            return response()->json([
                'success' => true,
                'message' => "Table shifted successfully from Table {$table->table_number} ({$table->table_name}) to Table {$targetTable->table_number} ({$targetTable->table_name})!",
                'tableSessions' => $tableSessions,
                'allTables' => $allTables,
                'availableTables' => $availableTables,
                'from_table_id' => $table->id,
                'new_table_id' => $targetTable->id,
            ]);
        });
    }

    /**
     * Cancel an individual item inside an active KOT.
     */
    public function cancelKotItem(Request $request, PosOrder $order, $item = null)
    {
        $itemModel = null;
        if ($item instanceof PosOrderItem) {
            $itemModel = $item;
        } elseif (is_numeric($item) && (int)$item > 0) {
            $itemModel = PosOrderItem::find((int)$item);
        }

        if (!$itemModel && $request->filled('item_id') && is_numeric($request->input('item_id'))) {
            $itemModel = PosOrderItem::find((int)$request->input('item_id'));
        }

        if (!$itemModel && $request->filled('item_name')) {
            $itemModel = $order->items()->where('item_name', $request->input('item_name'))->latest('id')->first();
        }

        if (!$itemModel) {
            return response()->json([
                'success' => false,
                'message' => 'Food item could not be found in this KOT ticket.',
            ], 404);
        }

        $item = $itemModel;

        if ($item->pos_order_id !== $order->id) {
            return response()->json([
                'success' => false,
                'message' => 'Item does not belong to this KOT.',
            ], 422);
        }

        if (!$order->is_kot || $order->payment_status === 'Settled' || $order->status === 'Cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Only active running KOT items can be cancelled.',
            ], 422);
        }

        return DB::transaction(function () use ($order, $item) {
            $itemName = $item->item_name;
            $qtyCancelled = (int) $item->quantity;

            // Restore kitchen store stock if applicable
            if ($item->pos_item_id) {
                $posDish = PosItem::lockForUpdate()->find($item->pos_item_id);
                if ($posDish) {
                    $platesBefore = $posDish->available_plates;
                    $platesAfter = $platesBefore + $qtyCancelled;
                    $posDish->available_plates = $platesAfter;
                    if ($posDish->status === 'Out of Stock' && $platesAfter > 0) {
                        $posDish->status = 'Active';
                    }
                    $posDish->save();

                    StoreMovement::create([
                        'pos_item_id' => $posDish->id,
                        'type' => 'IN',
                        'quantity' => $qtyCancelled,
                        'stock_before' => $platesBefore,
                        'stock_after' => $platesAfter,
                        'reference_no' => $order->order_number,
                        'issued_to_department' => 'Kitchen Return (KOT Item Cancelled)',
                        'remarks' => "Cancelled from KOT #{$order->order_number}: {$itemName} (+{$qtyCancelled} plates returned. Current: {$platesAfter})",
                        'performed_by' => 'POS Cashier',
                    ]);

                    // Automatically restore raw StoreItem ingredient stock
                    $posDish->load('ingredients.storeItem', 'storeItem');
                    if ($posDish->ingredients && $posDish->ingredients->isNotEmpty()) {
                        foreach ($posDish->ingredients as $recipe) {
                            $stItem = $recipe->storeItem;
                            if ($stItem && $recipe->quantity_per_plate > 0) {
                                $stItemLocked = StoreItem::lockForUpdate()->find($stItem->id);
                                if ($stItemLocked) {
                                    $stockBefore = (float) $stItemLocked->current_stock;
                                    $restoreQty = round($recipe->quantity_per_plate * $qtyCancelled, 3);
                                    $stockAfter = round($stockBefore + $restoreQty, 3);

                                    $stItemLocked->current_stock = $stockAfter;
                                    if ($stItemLocked->status === 'Out of Stock' && $stockAfter > 0) {
                                        $stItemLocked->status = ($stockAfter <= $stItemLocked->min_threshold) ? 'Low Stock Alert' : 'Optimal';
                                    }
                                    $stItemLocked->save();

                                    StoreMovement::create([
                                        'store_item_id' => $stItemLocked->id,
                                        'pos_item_id' => $posDish->id,
                                        'type' => 'IN',
                                        'quantity' => $restoreQty,
                                        'stock_before' => $stockBefore,
                                        'stock_after' => $stockAfter,
                                        'reference_no' => $order->order_number,
                                        'issued_to_department' => 'Kitchen Return (KOT Item Cancelled)',
                                        'remarks' => "Restored {$restoreQty} {$stItemLocked->unit} {$stItemLocked->name} due to cancellation of {$qtyCancelled} plates of '{$posDish->name}'",
                                        'performed_by' => 'POS Cashier',
                                    ]);
                                }
                            }
                        }
                    } elseif ($posDish->storeItem) {
                        $stItemLocked = StoreItem::lockForUpdate()->find($posDish->storeItem->id);
                        if ($stItemLocked) {
                            $stockBefore = (float) $stItemLocked->current_stock;
                            $platesPerUnit = (float)($stItemLocked->plates_per_unit ?: 1.0);
                            $restoreQty = round($qtyCancelled / $platesPerUnit, 3);
                            $stockAfter = round($stockBefore + $restoreQty, 3);

                            $stItemLocked->current_stock = $stockAfter;
                            if ($stItemLocked->status === 'Out of Stock' && $stockAfter > 0) {
                                $stItemLocked->status = ($stockAfter <= $stItemLocked->min_threshold) ? 'Low Stock Alert' : 'Optimal';
                            }
                            $stItemLocked->save();

                            StoreMovement::create([
                                'store_item_id' => $stItemLocked->id,
                                'pos_item_id' => $posDish->id,
                                'type' => 'IN',
                                'quantity' => $restoreQty,
                                'stock_before' => $stockBefore,
                                'stock_after' => $stockAfter,
                                'reference_no' => $order->order_number,
                                'issued_to_department' => 'Kitchen Return (KOT Item Cancelled)',
                                'remarks' => "Restored {$restoreQty} {$stItemLocked->unit} {$stItemLocked->name} due to cancellation of {$qtyCancelled} plates of '{$posDish->name}'",
                                'performed_by' => 'POS Cashier',
                            ]);
                        }
                    }
                }
            }

            // Sync with room service order item if present
            if ($order->room_service_order_id && $order->roomServiceOrder) {
                RoomServiceOrderItem::where('room_service_order_id', $order->room_service_order_id)
                    ->where('item_name', $itemName)
                    ->where('quantity', $qtyCancelled)
                    ->latest()
                    ->first()
                    ?->delete();
            }

            // Delete the item
            $item->delete();

            // Check remaining items in this KOT
            $remainingItems = $order->items()->get();
            $tableReleased = false;

            if ($remainingItems->isEmpty()) {
                // All items cancelled -> cancel this KOT ticket
                $order->update([
                    'status' => 'Cancelled',
                    'subtotal' => 0.00,
                    'tax_amount' => 0.00,
                    'total_amount' => 0.00,
                ]);

                if ($order->roomServiceOrder) {
                    $order->roomServiceOrder->update([
                        'order_status' => 'Cancelled',
                        'subtotal' => 0.00,
                        'tax_amount' => 0.00,
                        'total_amount' => 0.00,
                    ]);
                }

                // If table has no other active KOTs, release the table!
                if ($order->table_id) {
                    $otherActiveKots = PosOrder::where('table_id', $order->table_id)
                        ->where('id', '!=', $order->id)
                        ->where('is_kot', true)
                        ->whereNull('parent_order_id')
                        ->where('status', '!=', 'Cancelled')
                        ->where('payment_status', 'Pending')
                        ->exists();

                    if (!$otherActiveKots) {
                        TableManage::where('id', $order->table_id)->update(['status' => 'available']);
                        $tableReleased = true;
                    }
                }
            } else {
                // Recalculate totals
                $newSubtotal = (float) $remainingItems->sum('line_total');
                $taxRate = (float) ($order->tax_percentage ?: AppSetting::get('default_gst_pos', 5.00));
                $newTax = round($newSubtotal * ($taxRate / 100), 2);
                $newTotal = round($newSubtotal + $newTax, 2);

                $order->update([
                    'subtotal' => $newSubtotal,
                    'tax_amount' => $newTax,
                    'total_amount' => $newTotal,
                ]);

                if ($order->roomServiceOrder) {
                    $order->roomServiceOrder->update([
                        'subtotal' => $newSubtotal,
                        'tax_amount' => $newTax,
                        'total_amount' => $newTotal,
                    ]);
                }
            }

            $allTables = TableManage::with(['activeKots' => function ($q) {
                $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
            }])->orderBy('id', 'asc')->get();

            $availableTables = $allTables->where('status', 'available')->values();
            $tableSessions = $this->buildTableSessionsMap($allTables);

            return response()->json([
                'success' => true,
                'message' => "Item '{$itemName}' cancelled from KOT #{$order->order_number}." . ($remainingItems->isEmpty() ? ' (KOT cancelled as no items remain)' : ''),
                'tableSessions' => $tableSessions,
                'allTables' => $allTables,
                'availableTables' => $availableTables,
                'order_cancelled' => $remainingItems->isEmpty(),
                'table_released' => $tableReleased,
            ]);
        });
    }

    /**
     * Update items and quantities inside an active KOT.
     */
    public function updateKotItems(Request $request, PosOrder $order)
    {
        if (!$order->is_kot || $order->payment_status === 'Settled' || $order->status === 'Cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Only active running KOTs can be edited.',
            ], 422);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.pos_item_id' => 'nullable|exists:pos_items,id',
            'items.*.name' => 'required|string|max:255',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.instructions' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($order, $validated) {
            $existingItems = $order->items()->get()->keyBy('id');
            $submittedItemIds = collect($validated['items'])->pluck('id')->filter()->all();

            // Handle deleted items
            foreach ($existingItems as $oldId => $oldItem) {
                if (!in_array($oldId, $submittedItemIds)) {
                    // Restore stock
                    if ($oldItem->pos_item_id) {
                        $dish = PosItem::find($oldItem->pos_item_id);
                        if ($dish) {
                            $dish->increment('available_plates', (int)$oldItem->quantity);
                        }
                    }
                    $oldItem->delete();
                }
            }

            // Update or create items
            foreach ($validated['items'] as $itData) {
                $qty = (int) $itData['quantity'];
                $price = (float) $itData['price'];
                $lineTotal = round($qty * $price, 2);

                if (!empty($itData['id']) && $existingItems->has($itData['id'])) {
                    $existing = $existingItems->get($itData['id']);
                    $diff = $qty - (int)$existing->quantity;

                    if ($diff !== 0 && $existing->pos_item_id) {
                        $dish = PosItem::find($existing->pos_item_id);
                        if ($dish) {
                            if ($diff > 0) {
                                $dish->decrement('available_plates', $diff);
                            } else {
                                $dish->increment('available_plates', abs($diff));
                            }
                        }
                    }

                    $existing->update([
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                        'instructions' => $itData['instructions'] ?? null,
                    ]);
                } else {
                    // Brand new line item added to this KOT
                    PosOrderItem::create([
                        'pos_order_id' => $order->id,
                        'pos_item_id' => $itData['pos_item_id'] ?? null,
                        'item_name' => $itData['name'],
                        'unit_price' => $price,
                        'quantity' => $qty,
                        'line_total' => $lineTotal,
                        'instructions' => $itData['instructions'] ?? null,
                    ]);

                    if (!empty($itData['pos_item_id'])) {
                        $dish = PosItem::find($itData['pos_item_id']);
                        if ($dish) {
                            $dish->decrement('available_plates', $qty);
                        }
                    }
                }
            }

            // Recalculate totals
            $updatedItems = $order->items()->get();
            $newSubtotal = (float) $updatedItems->sum('line_total');
            $taxRate = (float) ($order->tax_percentage ?: AppSetting::get('default_gst_pos', 5.00));
            $newTax = round($newSubtotal * ($taxRate / 100), 2);
            $newTotal = round($newSubtotal + $newTax, 2);

            $order->update([
                'subtotal' => $newSubtotal,
                'tax_amount' => $newTax,
                'total_amount' => $newTotal,
            ]);

            $allTables = TableManage::with(['activeKots' => function ($q) {
                $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
            }])->orderBy('id', 'asc')->get();

            $availableTables = $allTables->where('status', 'available')->values();
            $tableSessions = $this->buildTableSessionsMap($allTables);

            $order->load(['items', 'room', 'booking.guest', 'tableManage']);

            return response()->json([
                'success' => true,
                'message' => "KOT #{$order->order_number} items successfully updated!",
                'order' => $order,
                'tableSessions' => $tableSessions,
                'allTables' => $allTables,
                'availableTables' => $availableTables,
            ]);
        });
    }

    /**
     * Generate unique KOT order number: KOT-YYYYMMDD-XXXX
     */
    private function generateUniqueKotNumber(): string
    {
        $datePrefix = 'KOT-' . date('Ymd') . '-';
        $lastOrder = PosOrder::where('order_number', 'like', $datePrefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        $nextSeq = 1;
        if ($lastOrder && preg_match('/KOT-\d+-(\d+)/', $lastOrder->order_number, $matches)) {
            $nextSeq = ((int)$matches[1]) + 1;
        }

        do {
            $num = $datePrefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (PosOrder::where('order_number', $num)->exists());

        return $num;
    }

    /**
     * Generate unique Bill order number: {serial}/RF (Restaurant) or {serial}/RMF (Room Service)
     */
    private function generateUniqueBillNumber(string $suffix = 'RF'): string
    {
        $suffix = strtoupper($suffix) === 'RMF' ? 'RMF' : 'RF';
        $existing = PosOrder::where('order_number', 'like', '%/' . $suffix)
            ->pluck('order_number');

        $maxSeq = 0;
        foreach ($existing as $ordNo) {
            if (preg_match('/^(\d+)\/' . $suffix . '$/i', trim($ordNo), $m)) {
                $val = (int)$m[1];
                if ($val > $maxSeq) {
                    $maxSeq = $val;
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $num = $nextSeq . '/' . $suffix;
            $nextSeq++;
        } while (PosOrder::where('order_number', $num)->exists());

        return $num;
    }

    /**
     * Food Settlement & Sales Register Page (Grouped by Restaurant /RF & Room Service /RMF)
     */
    public function foodSettlementIndex(Request $request)
    {
        $today = now()->toDateString();
        $preset = $request->query('preset', 'today');

        if ($request->filled('from_date') || $request->filled('to_date')) {
            $fromDate = $request->query('from_date', $today);
            $toDate = $request->query('to_date', $today);
            $preset = 'custom';
        } else {
            switch ($preset) {
                case 'yesterday':
                    $fromDate = now()->subDay()->toDateString();
                    $toDate = $fromDate;
                    break;
                case 'this_week':
                    $fromDate = now()->startOfWeek()->toDateString();
                    $toDate = now()->endOfWeek()->toDateString();
                    break;
                case 'this_month':
                    $fromDate = now()->startOfMonth()->toDateString();
                    $toDate = now()->endOfMonth()->toDateString();
                    break;
                case 'all':
                    $fromDate = null;
                    $toDate = null;
                    break;
                case 'today':
                default:
                    $fromDate = $today;
                    $toDate = $today;
                    break;
            }
        }

        $outlet = $request->query('outlet', 'all');
        $billingType = $request->query('billing_type', 'all');
        $zeroOnly = $request->boolean('zero_only');
        $search = trim((string)$request->query('search', ''));

        $query = PosOrder::with(['items', 'room', 'booking.guest.title', 'tableManage'])
            ->where('is_kot', false)
            ->where('status', '!=', 'Cancelled');

        if ($fromDate && $toDate) {
            $query->whereDate('created_at', '>=', $fromDate)
                  ->whereDate('created_at', '<=', $toDate);
        }

        if ($billingType !== 'all' && $billingType !== '') {
            $query->where('billing_type', $billingType);
        }

        if ($zeroOnly) {
            $query->where('total_amount', '<=', 0);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('table_number', 'like', "%{$search}%")
                  ->orWhere('room_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();

        $restaurantBills = collect();
        $roomServiceBills = collect();

        foreach ($orders as $o) {
            $isRoomService = ($o->order_type === 'Room Dining') || str_ends_with(strtoupper((string)$o->order_number), '/RMF');
            if ($outlet === 'RF' && $isRoomService) {
                continue;
            }
            if ($outlet === 'RMF' && !$isRoomService) {
                continue;
            }

            $netAmount = max(0, round((float)$o->subtotal - (float)$o->discount_amount, 2));
            $billAmount = round((float)$o->total_amount, 2);
            $isTransferred = ($o->payment_status === 'Transferred to Room');
            $hasRoomGuest = !empty($o->room_id) || !empty($o->booking_id) || !empty($o->room_number);
            $canTransferToRoom = !$isRoomService
                && $billAmount > 0
                && !$isTransferred
                && $hasRoomGuest
                && $o->billing_type !== 'Charged to Room Folio';

            $tableOrRoom = $isRoomService
                ? ($o->room_number ?: ($o->room?->room_number ?? '-'))
                : ($o->tableManage?->table_number ?: ($o->table_number ?: 'Takeaway'));

            $row = (object)[
                'id' => $o->id,
                'bill_no' => $o->order_number,
                'bill_date' => $o->created_at ? $o->created_at->format('d-M-Y') : '-',
                'bill_time' => $o->created_at ? $o->created_at->format('H:i:s') : '-',
                'table_or_room' => $tableOrRoom,
                'room_id' => $o->room_id,
                'guest_name' => $o->customer_name ?: 'Guest',
                'billing_type' => $o->billing_type ?: '-',
                'payment_status' => $o->payment_status ?: '-',
                'remarks' => $o->special_instructions ?: '',
                'net_amount' => $netAmount,
                'bill_amount' => $billAmount,
                'is_zero' => ($billAmount <= 0),
                'is_transferred' => $isTransferred,
                'can_transfer_to_room' => $canTransferToRoom,
                'section' => $isRoomService ? 'RMF' : 'RF',
            ];

            if ($isRoomService) {
                $roomServiceBills->push($row);
            } else {
                $restaurantBills->push($row);
            }
        }

        $restaurantNetTotal = round($restaurantBills->sum('net_amount'), 2);
        $restaurantBillTotal = round($restaurantBills->sum('bill_amount'), 2);
        $roomNetTotal = round($roomServiceBills->sum('net_amount'), 2);
        $roomBillTotal = round($roomServiceBills->sum('bill_amount'), 2);
        $grandNetTotal = round($restaurantNetTotal + $roomNetTotal, 2);
        $grandBillTotal = round($restaurantBillTotal + $roomBillTotal, 2);

        $activeRooms = Room::with(['bookings' => function ($q) {
            $q->whereIn('status', ['Checked In', 'Stay Over'])
              ->whereNull('primary_booking_id')
              ->with('guest.title')
              ->latest('id');
        }])
        ->whereHas('bookings', function ($q) {
            $q->whereIn('status', ['Checked In', 'Stay Over']);
        })
        ->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')
        ->get()
        ->map(function ($rm) {
            $bk = $rm->bookings->first() ?? Booking::where('room_id', $rm->id)->whereIn('status', ['Checked In', 'Stay Over'])->with('guest.title')->latest('id')->first();
            $g = $bk?->primaryBooking?->guest ?? $bk?->guest;
            $gName = $g ? trim(($g->title?->name ? $g->title->name . ' ' : '') . $g->guest_name) : 'Guest';
            return (object)[
                'id' => $rm->id,
                'room_number' => $rm->room_number,
                'guest_name' => $gName,
            ];
        });

        return view('pos.food-settlement', compact(
            'restaurantBills',
            'roomServiceBills',
            'restaurantNetTotal',
            'restaurantBillTotal',
            'roomNetTotal',
            'roomBillTotal',
            'grandNetTotal',
            'grandBillTotal',
            'activeRooms',
            'fromDate',
            'toDate',
            'preset',
            'outlet',
            'billingType',
            'zeroOnly',
            'search'
        ));
    }

    /**
     * Transfer a Restaurant (/RF) bill to a Residing Guest's Room Folio (creates new /RMF bill & zeroes /RF bill)
     */
    public function transferFoodBillToRoom(Request $request, PosOrder $order)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        if ($order->is_kot) {
            return response()->json(['success' => false, 'message' => 'Only settled bills can be transferred to a room.'], 422);
        }

        if ((float)$order->total_amount <= 0 || $order->payment_status === 'Transferred to Room') {
            return response()->json(['success' => false, 'message' => 'This bill has already been cancelled or transferred.'], 422);
        }

        return DB::transaction(function () use ($validated, $order) {
            $order->load('items');

            $room = Room::with(['bookings' => function ($q) {
                $q->whereIn('status', ['Checked In', 'Stay Over'])
                  ->with(['guest.title', 'primaryBooking.guest.title'])
                  ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
                  ->latest('id');
            }])->findOrFail($validated['room_id']);

            $booking = $room->bookings->first(fn($b) => is_null($b->primary_booking_id)) ?? $room->bookings->first();
            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => "No active Checked-In guest found in Room #{$room->room_number}.",
                ], 422);
            }

            $primaryBooking = $booking->primaryBooking ?? $booking;
            $primaryGuest = $primaryBooking->guest;
            $guestName = $primaryGuest
                ? trim(($primaryGuest->title?->name ? $primaryGuest->title->name . ' ' : '') . $primaryGuest->guest_name)
                : ($order->customer_name ?: 'Guest');

            $rmfNumber = $this->generateUniqueBillNumber('RMF');
            $customRemark = trim((string)($validated['remarks'] ?? ''));
            $rmfRemark = $customRemark !== ''
                ? $customRemark
                : "Transferred to Room #{$room->room_number} bill from Restaurant Bill {$order->order_number}.";
            $rfRemark = "Transferred to Room #{$room->room_number} bill ({$rmfNumber}).";

            // 1. Create RoomServiceOrder so it reflects in Guest Folio / Settlement / Checkout
            $rsOrderSeq = RoomServiceOrder::count() + 1;
            $rsOrderNo = 'ORD-' . date('Y') . '-' . str_pad($rsOrderSeq, 4, '0', STR_PAD_LEFT);

            $rsOrder = RoomServiceOrder::create([
                'order_number' => $rsOrderNo,
                'booking_id' => $primaryBooking->id,
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'table_number' => $order->table_number,
                'guest_name' => $guestName,
                'subtotal' => $order->subtotal,
                'discount_type' => $order->discount_type,
                'discount_percentage' => $order->discount_percentage,
                'discount_amount' => $order->discount_amount,
                'tax_amount' => $order->tax_amount,
                'total_amount' => $order->total_amount,
                'payment_status' => 'Charged to Room Folio',
                'order_status' => 'Delivered',
                'special_instructions' => $rmfRemark,
                'served_by' => $order->server_name ?: 'POS Cashier',
            ]);

            foreach ($order->items as $it) {
                RoomServiceOrderItem::create([
                    'room_service_order_id' => $rsOrder->id,
                    'hotel_service_id' => null,
                    'item_name' => $it->item_name,
                    'unit_price' => $it->unit_price,
                    'quantity' => $it->quantity,
                    'line_total' => $it->line_total,
                    'instructions' => $it->instructions,
                ]);
            }

            // 2. Create new /RMF PosOrder with exact same items & amounts
            $rmfOrder = PosOrder::create([
                'order_number' => $rmfNumber,
                'order_type' => 'Room Dining',
                'is_kot' => false,
                'kot_number' => null,
                'kot_sequence' => 1,
                'table_number' => $order->table_number,
                'table_id' => $order->table_id,
                'room_id' => $room->id,
                'booking_id' => $primaryBooking->id,
                'customer_name' => $guestName,
                'customer_phone' => $primaryGuest?->mobile ?? $order->customer_phone,
                'customer_gstin' => $order->customer_gstin,
                'room_number' => $room->room_number,
                'subtotal' => $order->subtotal,
                'discount_type' => $order->discount_type,
                'discount_percentage' => $order->discount_percentage,
                'discount_amount' => $order->discount_amount,
                'tax_percentage' => $order->tax_percentage,
                'tax_amount' => $order->tax_amount,
                'total_amount' => $order->total_amount,
                'billing_type' => 'Charged to Room Folio',
                'payment_status' => 'Charged to Room Folio',
                'status' => 'Delivered',
                'server_name' => $order->server_name ?: 'POS Cashier',
                'special_instructions' => $rmfRemark,
                'room_service_order_id' => $rsOrder->id,
            ]);

            foreach ($order->items as $it) {
                PosOrderItem::create([
                    'pos_order_id' => $rmfOrder->id,
                    'pos_item_id' => $it->pos_item_id,
                    'item_name' => $it->item_name,
                    'unit_price' => $it->unit_price,
                    'quantity' => $it->quantity,
                    'line_total' => $it->line_total,
                    'instructions' => $it->instructions,
                ]);
            }

            // 3. Cancel old RoomServiceOrder if any
            if ($order->room_service_order_id) {
                RoomServiceOrder::where('id', $order->room_service_order_id)
                    ->update(['order_status' => 'Cancelled']);
            }

            // 4. Zero-out original /RF bill and mark as cancelled/transferred (shown in RED)
            $order->update([
                'subtotal' => 0.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 0.00,
                'payment_status' => 'Transferred to Room',
                'special_instructions' => $rfRemark,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Bill {$order->order_number} transferred to Room #{$room->room_number} as {$rmfNumber}.",
                'rmf_bill_no' => $rmfNumber,
            ]);
        });
    }
}
