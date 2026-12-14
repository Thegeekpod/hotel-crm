<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\ActivityLog;
use App\Models\PosItem;
use App\Models\AppSetting;
use App\Models\PaymentMode;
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
use App\Services\KitchenStockService;

class PosController extends Controller
{
    /**
     * All allowed billing / settlement modes (Folio + legacy + active Admin Payment Modes).
     */
    private function allowedBillingTypes(): array
    {
        return array_values(array_unique(array_merge(
            ['Charged to Room Folio', 'Cash Paid', 'Digital UPI / Card Paid', 'Pending Settlement'],
            PaymentMode::where('status', 'Active')->pluck('name')->all()
        )));
    }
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
              ->with(['guest.company', 'primaryBooking.guest.company', 'company', 'primaryBooking.company'])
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
            $companyObj = $primaryBooking->company
                ?? $effectiveBooking->company
                ?? $primaryGuest->company
                ?? null;
            $companyId = $primaryBooking->company_id
                ?? $effectiveBooking->company_id
                ?? $primaryGuest->company_id
                ?? ($companyObj?->id ?? null);
            if ($foodDiscVal <= 0 && $companyObj) {
                $foodDiscType = $companyObj->food_discount ?? 'percentage';
                $foodDiscVal = (float)($companyObj->food_value ?? 0);
            }

            $privCardNo = $primaryGuest->privilege_card_no ?? null;
            $hasPrivCard = (bool)($primaryGuest->has_privilege_card ?? false) || !empty($privCardNo);
            $privFoodType = $primaryBooking->privilege_food_discount_type ?? ($effectiveBooking->privilege_food_discount_type ?? ($foodDiscType ?: 'percentage'));
            $privFoodVal = (float)($primaryBooking->privilege_food_discount_value ?? ($effectiveBooking->privilege_food_discount_value ?? $foodDiscVal));
            if ($privCardNo && $privFoodVal <= 0) {
                $pm = \App\Models\PrivilegeMember::where('privilege_number', $privCardNo)->where('status', 'Active')->first();
                if ($pm) {
                    $privFoodType = $pm->food_discount_type ?: 'percentage';
                    $privFoodVal = (float)$pm->food_discount_value;
                }
            }

            $selectableRooms->push((object)[
                'id' => $room->id,
                'room_number' => $room->room_number,
                'guest_name' => trim($primaryGuest->guest_name),
                'booking_id' => $primaryBooking->id,
                'status' => $primaryBooking->status,
                'has_food_advance' => $faSummary['has_food_advance'],
                'food_advance_amount' => round($faSummary['advance_amount']),
                'remaining_advance' => round($faSummary['remaining_advance']),
                'used_food_advance' => round($faSummary['used_amount']),
                'fa_summary' => $faSummary,
                'has_food_discount' => $foodDiscVal > 0,
                'food_discount' => $foodDiscType ?: 'percentage',
                'food_value' => $foodDiscVal,
                'formatted_food_discount' => $foodDiscVal > 0 ? ($foodDiscType === 'amount' ? '₹' . number_format(round($foodDiscVal), 0) : $foodDiscVal . '%') : '0%',
                'has_privilege_card' => $hasPrivCard,
                'privilege_card_no' => $privCardNo,
                'privilege_food_discount_type' => $privFoodType ?: 'percentage',
                'privilege_food_discount_value' => $privFoodVal,
                'company_id' => $companyId ?: '',
                'company_name' => $companyObj?->name ?? '',
                'company_address' => $companyObj?->address ?? ($effectiveBooking?->company_address ?? ($effectiveBooking?->primaryBooking?->company_address ?? '')),
                'customer_gstin' => $this->resolvePosGstin(null, $companyObj, $effectiveBooking),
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
        $companies = \App\Models\Company::where('status', 'Active')->orderBy('name')->get();
        $paymentModes = PaymentMode::where('status', 'Active')->orderBy('id')->get();

        // 5. Tables: With their active running KOTs
        $defaultGstPos = (float) AppSetting::get('default_gst_pos', 5.00);

        $allTables = TableManage::with(['activeKots' => function ($q) {
            $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
        }])->orderBy('id', 'asc')->get();

        $availableTables = $allTables->where('status', 'available')->values();

        // 6. Build structured table, room & takeaway active sessions maps + unsettled bills list for the frontend
        $tableSessions = $this->buildTableSessionsMap($allTables, $defaultGstPos);
        $roomSessions = $this->buildRoomSessionsMap($defaultGstPos);
        $takeawaySessions = $this->buildTakeawaySessionsMap($defaultGstPos);
        $unsettledBills = $this->buildUnsettledBillsList($tableSessions, $roomSessions, $takeawaySessions);

        return view('pos.index', compact(
            'menuItems',
            'selectableRooms',
            'companies',
            'paymentModes',
            'recentOrders',
            'todayOrdersCount',
            'todaySalesTotal',
            'activeKotCount',
            'chargedToRoomCount',
            'menuCategories',
            'availableTables',
            'allTables',
            'defaultGstPos',
            'tableSessions',
            'roomSessions',
            'takeawaySessions',
            'unsettledBills'
        ));
    }

    /**
     * Display dedicated POS Orders & KOT History page.
     */
    public function ordersIndex(Request $request)
    {
        $nature = $request->query('nature', 'kot');
        if (!in_array($nature, ['kot', 'rmf', 'rf', 'bill'], true)) {
            $nature = 'kot';
        }

        $baseQuery = PosOrder::with(['items', 'room', 'booking.guest', 'parentOrder'])->latest();

        // Search
        if ($request->filled('search')) {
            $s = trim($request->search);
            $baseQuery->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('kot_number', 'like', "%{$s}%")
                  ->orWhere('customer_name', 'like', "%{$s}%")
                  ->orWhere('customer_phone', 'like', "%{$s}%")
                  ->orWhere('customer_gstin', 'like', "%{$s}%")
                  ->orWhere('company_name', 'like', "%{$s}%")
                  ->orWhere('table_number', 'like', "%{$s}%")
                  ->orWhere('room_number', 'like', "%{$s}%")
                  ->orWhereHas('items', function ($iq) use ($s) {
                      $iq->where('item_name', 'like', "%{$s}%");
                  });
            });
        }

        // Order Type filter
        if ($request->filled('type') && $request->type !== 'all') {
            $baseQuery->where('order_type', $request->type);
        }

        // Status filter
        if ($request->filled('status') && $request->status !== 'all') {
            $baseQuery->where('status', $request->status);
        }

        // Billing Mode filter
        if ($request->filled('billing_type') && $request->billing_type !== 'all') {
            $baseQuery->where('billing_type', $request->billing_type);
        }

        // Date filter
        if ($request->filled('date')) {
            $baseQuery->whereDate('created_at', $request->date);
        }

        $rmfScope = function ($q) {
            $q->where('order_number', 'like', '%/RMF')
              ->orWhere(function ($sub) {
                  $sub->where('order_number', 'not like', '%/RF')
                      ->where('order_type', 'Room Dining');
              });
        };
        $rfScope = function ($q) {
            $q->where('order_number', 'like', '%/RF')
              ->orWhere(function ($sub) {
                  $sub->where('order_number', 'not like', '%/RMF')
                      ->where(function ($t) {
                          $t->where('order_type', '!=', 'Room Dining')
                            ->orWhereNull('order_type');
                      });
              });
        };

        $kotCount = (clone $baseQuery)->where('is_kot', true)->count();
        $rmfCount = (clone $baseQuery)->where('is_kot', false)->where($rmfScope)->count();
        $rfCount = (clone $baseQuery)->where('is_kot', false)->where($rfScope)->count();
        $billCount = $rmfCount + $rfCount;

        if ($nature === 'kot') {
            $query = (clone $baseQuery)->where('is_kot', true);
        } elseif ($nature === 'rmf') {
            $query = (clone $baseQuery)->where('is_kot', false)->where($rmfScope);
        } elseif ($nature === 'rf') {
            $query = (clone $baseQuery)->where('is_kot', false)->where($rfScope);
        } else {
            $query = (clone $baseQuery)->where('is_kot', false);
        }

        $isBillNature = in_array($nature, ['rmf', 'rf', 'bill'], true);

        // Single Excel Export (Normal or Filter-wise, respects active KOT / RMF / RF tab)
        if ($request->query('export') === 'excel') {
            $exportOrders = (clone $query)->get();
            $rows = [];
            foreach ($exportOrders as $idx => $order) {
                $dest = $order->order_type === 'Room Dining'
                    ? ('Room ' . ($order->room_number ?: '-'))
                    : ($order->order_type === 'Table Dine-in'
                        ? (($order->table_number ?: 'Table') . ($order->room_number ? ' (Room ' . $order->room_number . ')' : ''))
                        : ('Takeaway' . ($order->table_number ? ' (' . $order->table_number . ')' : '')));
                $itemsText = $order->items->map(fn($it) => $it->item_name . ' x' . $it->quantity)->implode(', ');

                if ($isBillNature) {
                    $rows[] = [
                        $idx + 1,
                        $order->order_number,
                        $order->created_at ? $order->created_at->format('d M Y, h:i A') : '-',
                        $order->order_type ?? '-',
                        $dest,
                        $order->customer_name ?: 'Walk-in Guest',
                        $order->customer_phone ?: '-',
                        $itemsText ?: '-',
                        (int)$order->items->sum('quantity'),
                        round((float)($order->total_amount ?? 0), 2),
                        $order->billing_type ?? '-',
                        $order->status ?? '-',
                    ];
                } else {
                    $rows[] = [
                        $idx + 1,
                        $order->order_number,
                        'KOT #' . ($order->kot_sequence ?: 1),
                        $order->created_at ? $order->created_at->format('d M Y, h:i A') : '-',
                        $order->order_type ?? '-',
                        $dest,
                        $order->customer_name ?: 'Walk-in Guest',
                        $order->customer_phone ?: '-',
                        $itemsText ?: '-',
                        (int)$order->items->sum('quantity'),
                        $order->status ?? '-',
                        $order->parentOrder?->order_number ?? '-',
                    ];
                }
            }

            $filterParts = [];
            if ($request->filled('date')) $filterParts[] = 'Date: ' . $request->date;
            if ($request->filled('type') && $request->type !== 'all') $filterParts[] = 'Type: ' . $request->type;
            if ($request->filled('status') && $request->status !== 'all') $filterParts[] = 'Status: ' . $request->status;
            if ($request->filled('billing_type') && $request->billing_type !== 'all') $filterParts[] = 'Billing: ' . $request->billing_type;
            if ($request->filled('search')) $filterParts[] = 'Search: ' . trim($request->search);
            $tabLabel = match ($nature) {
                'rmf' => 'RMF Bills',
                'rf' => 'RF Bills',
                'bill' => 'RMF / RF Bills',
                default => 'KOT Tickets',
            };
            $filePrefix = match ($nature) {
                'rmf' => 'rmf_bills_',
                'rf' => 'rf_bills_',
                'bill' => 'rmf_rf_bills_',
                default => 'kot_history_',
            };
            $subtitle = $tabLabel . (!empty($filterParts) ? ' | ' . implode(' | ', $filterParts) : ' | All Records');

            $headers = $isBillNature
                ? ['SL', 'Bill #', 'Date & Time', 'Order Type', 'Destination', 'Guest / Customer', 'Phone', 'Items', 'Total Qty', 'Total Bill (₹)', 'Billing Mode', 'Status']
                : ['SL', 'KOT #', 'Sequence', 'Date & Time', 'Order Type', 'Destination', 'Guest / Customer', 'Phone', 'Items', 'Total Qty', 'Status', 'Settled Bill #'];

            return \App\Support\ExcelExportHelper::downloadXls(
                $filePrefix . (!empty($filterParts) ? 'filtered_' : 'all_') . date('Ymd_His') . '.xlsx',
                'HOTEL SAGAR SONNET — ' . strtoupper($tabLabel),
                $subtitle,
                [[
                    'heading' => $tabLabel . ' (' . count($rows) . ' records)',
                    'headers' => $headers,
                    'rows' => $rows,
                ]]
            );
        }

        // Backend Pagination
        $perPage = $request->query('per_page', 10);
        if ($perPage === 'all') {
            $orders = $query->paginate(1000)->withQueryString();
        } else {
            $perPage = (int)$perPage > 0 ? (int)$perPage : 10;
            $orders = $query->paginate($perPage)->withQueryString();
        }

        return view('pos.orders', compact('orders', 'nature', 'kotCount', 'rmfCount', 'rfCount', 'billCount'));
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

        // Excel Export (.xls / .xlsx) if requested — KOT tickets only
        if ($request->query('export') === 'excel') {
            $isAll = $request->query('scope') === 'all';
            $exportQuery = $isAll ? PosOrder::query() : (clone $baseQuery);
            $exportOrders = $exportQuery->where('is_kot', true)
                ->with(['items', 'room', 'booking.guest', 'tableManage'])
                ->latest()
                ->get();

            $activeKots = $exportOrders->where('status', '!=', 'Cancelled');
            $summaryRows = [
                ['Total KOT Tickets', $exportOrders->count()],
                ['Active / Settled KOTs', $activeKots->count()],
                ['Cancelled KOTs', $exportOrders->where('status', 'Cancelled')->count()],
                ['Subtotal (INR)', round((float) $activeKots->sum('subtotal'), 2)],
                ['Food Discount (INR)', round((float) $activeKots->sum('discount_amount'), 2)],
                ['Universal Discount (INR)', round((float) $activeKots->sum('universal_discount_amount'), 2)],
                ['GST (INR)', round((float) $activeKots->sum('tax_amount'), 2)],
                ['Total KOT Amount (INR)', round((float) $activeKots->sum('total_amount'), 2)],
            ];

            $orderRows = [];
            foreach ($exportOrders as $ord) {
                $itemsSummary = $ord->items->map(fn ($it) => $it->item_name . ' (x' . $it->quantity . ')')->implode(', ');
                $totalQty = (int) $ord->items->sum('quantity');
                $guestName = $ord->customer_name ?: ($ord->booking?->guest?->guest_name ?? 'Walk-in');
                $orderRows[] = [
                    $ord->kot_number ?: $ord->order_number,
                    $ord->created_at ? $ord->created_at->format('d M Y, h:i A') : '-',
                    $ord->order_type,
                    $ord->table_number ? $ord->table_number : ($ord->tableManage ? $ord->tableManage->table_number : '-'),
                    $ord->room_number ? 'Room ' . $ord->room_number : ($ord->room ? 'Room ' . $ord->room->room_number : '-'),
                    $guestName,
                    $itemsSummary ?: '-',
                    $totalQty,
                    (float) $ord->subtotal,
                    (float) $ord->discount_amount,
                    (float) ($ord->universal_discount_amount ?? 0),
                    (float) $ord->tax_amount,
                    (float) $ord->total_amount,
                    $ord->status,
                ];
            }

            $subtitle = $isAll ? 'Scope: All KOT Tickets' : ('Filter: ' . strtoupper($dateFilter) . (!empty($search) ? ' | Search: ' . $search : ''));
            $filename = 'pos_kots_report_' . ($isAll ? 'all_' : 'filtered_') . date('Ymd_His') . '.xlsx';

            return \App\Support\ExcelExportHelper::downloadXls($filename, 'HOTEL SAGAR SONNET - POS KOT REPORT', $subtitle, [
                [
                    'heading' => '1. POS KOT Summary',
                    'headers' => ['Metric', 'Value'],
                    'rows' => $summaryRows,
                ],
                [
                    'heading' => '2. KOT Tickets',
                    'headers' => ['KOT #', 'Date & Time', 'Type', 'Table', 'Room', 'Customer / Guest', 'Items', 'Qty', 'Subtotal', 'Discount', 'Universal Discount', 'GST', 'Total Amount', 'Status'],
                    'rows' => $orderRows,
                ],
            ]);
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

        // Financial totals (for master bills or non-cancelled sales; exclude zeroed transferred bills)
        $salesSourceQuery = ($nature === 'kot') 
            ? (clone $baseQuery)->where('status', '!=', 'Cancelled')
            : (clone $baseQuery)->where('is_kot', false)
                ->where('status', '!=', 'Cancelled')
                ->whereNotIn('payment_status', ['Transferred to Room', 'Transferred to RF']);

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
        $cashRevenue = (clone $salesSourceQuery)->whereIn('billing_type', ['Cash Paid', 'Cash'])->sum('total_amount');
        $upiCardRevenue = (clone $salesSourceQuery)
            ->where('payment_status', 'Paid')
            ->whereNotIn('billing_type', ['Cash Paid', 'Cash', 'Charged to Room Folio', 'Pending Settlement'])
            ->sum('total_amount');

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
            $orders = (clone $baseQuery)->with(['items', 'room', 'booking.guest', 'booking.company', 'tableManage', 'parentOrder', 'kotOrders'])->latest()->paginate(1000)->withQueryString();
        } else {
            $perPage = (int)$perPage > 0 ? (int)$perPage : 25;
            $orders = (clone $baseQuery)->with(['items', 'room', 'booking.guest', 'booking.company', 'tableManage', 'parentOrder', 'kotOrders'])->latest()->paginate($perPage)->withQueryString();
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
            'takeaway_session_key' => 'nullable|string|max:64',
            'takeaway_note' => 'nullable|string|max:255',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'customer_gstin' => 'nullable|string|max:30',
            'billing_type' => ['nullable', Rule::in($this->allowedBillingTypes())],
            'special_instructions' => 'nullable|string|max:500',
            'has_privilege_card' => 'nullable',
            'privilege_card_no' => 'nullable|string|max:100',
            'food_discount_type' => 'nullable|in:percentage,amount',
            'food_discount_value' => 'nullable|numeric|min:0',
            'universal_discount_type' => 'nullable|in:percentage,amount',
            'universal_discount_value' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.pos_item_id' => 'nullable|exists:pos_items,id',
            'items.*.name' => 'required|string|max:255',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.instructions' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $isRoomDining = ($validated['order_type'] === 'Room Dining');
            
            // Default to KOT for Room Dining (when room KOT workflow is used), Table Dine-in, & Takeaway
            // unless action === 'bill' or is_kot === false is explicitly passed
            $isKot = false;
            if ($request->has('is_kot')) {
                $isKot = filter_var($request->input('is_kot'), FILTER_VALIDATE_BOOLEAN);
            } elseif ($request->input('action') === 'bill') {
                $isKot = false;
            } elseif ($request->input('action') === 'kot') {
                $isKot = true;
            } else {
                $isKot = $isRoomDining
                    ? !empty($validated['room_id'])
                    : (empty($validated['billing_type']) || $validated['billing_type'] === 'Pending Settlement');
            }

            $billingType = $isKot ? 'Pending Settlement' : ($validated['billing_type'] ?? ($isRoomDining ? 'Charged to Room Folio' : 'Cash Paid'));

            $room = null;
            $booking = null;
            $roomNumber = null;
            $takeawayNote = trim((string)($validated['takeaway_note'] ?? '')) ?: null;
            $takeawaySessionKey = trim((string)($validated['takeaway_session_key'] ?? '')) ?: null;
            $customerName = $validated['customer_name'] ?? ($isRoomDining ? 'Room Guest' : ($takeawayNote ?: 'Walk-in Guest'));

            if ($validated['order_type'] === 'Takeaway' && empty($validated['table_id']) && empty($validated['table_number'])) {
                if ($takeawaySessionKey) {
                    $existingTw = PosOrder::where('takeaway_session_key', $takeawaySessionKey)
                        ->where('status', '!=', 'Cancelled')
                        ->orderBy('id', 'asc')
                        ->first();
                    if ($existingTw) {
                        if ($takeawayNote === null && !empty($existingTw->takeaway_note)) {
                            $takeawayNote = $existingTw->takeaway_note;
                        }
                        if ($customerName === 'Walk-in Guest' && !empty($existingTw->customer_name)) {
                            $customerName = $existingTw->customer_name;
                        }
                    }
                } else {
                    $takeawaySessionKey = $this->generateUniqueTakeawaySessionKey();
                }

                if ($takeawayNote && ($customerName === 'Walk-in Guest' || $customerName === 'Takeaway Guest')) {
                    $customerName = $takeawayNote;
                }
            } else {
                $takeawaySessionKey = null;
            }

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

            // Subtotal calculation (Round Figure)
            $subtotal = 0;
            foreach ($validated['items'] as $item) {
                $subtotal += ($item['price'] * $item['quantity']);
            }
            $subtotal = round($subtotal);

            // Privilege / Food Discount calculation
            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            $hasPosPrivilege = filter_var($request->input('has_privilege_card'), FILTER_VALIDATE_BOOLEAN);
            $privCardNo = $hasPosPrivilege ? (trim((string)$request->input('privilege_card_no', '')) ?: null) : null;
            $posFoodDiscVal = (float)$request->input('food_discount_value', 0);

            if ($posFoodDiscVal > 0) {
                $foodDiscType = $request->input('food_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage';
                $foodDiscVal = $posFoodDiscVal;
                if ($foodDiscType === 'amount') {
                    $discountAmount = min($subtotal, round($foodDiscVal));
                } else {
                    $discountAmount = round($subtotal * ($foodDiscVal / 100));
                }
            } elseif ($booking) {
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
                            $discountAmount = min($subtotal, round($foodDiscVal));
                        } else {
                            $discountAmount = round($subtotal * ($foodDiscVal / 100));
                        }
                    }
                }
            }

            $discountAmount = round($discountAmount);
            $taxableSubtotal = max(0, round($subtotal - $discountAmount));
            $taxRate = (float) AppSetting::get('default_gst_pos', 5.00);
            $taxAmount = round($taxableSubtotal * ($taxRate / 100));
            $grossTotal = round($taxableSubtotal + $taxAmount);

            // Universal Food Discount (applied on overall bill after GST for ANY guest)
            $uniDiscType = null;
            $uniDiscVal = (float) $request->input('universal_discount_value', 0);
            $uniDiscAmount = 0.0;
            if ($uniDiscVal > 0 && $grossTotal > 0) {
                $uniDiscType = $request->input('universal_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage';
                if ($uniDiscType === 'amount') {
                    $uniDiscAmount = min($grossTotal, round($uniDiscVal));
                } else {
                    $uniDiscAmount = min($grossTotal, round($grossTotal * ($uniDiscVal / 100)));
                }
            }

            $totalAmount = max(0, round($grossTotal - $uniDiscAmount));

            // Determine KOT sequence for this table, room, or takeaway session
            $kotSequence = 1;
            if ($tableRecord) {
                $prevKotsCount = PosOrder::where('table_id', $tableRecord->id)
                    ->where('is_kot', true)
                    ->where('status', '!=', 'Cancelled')
                    ->whereIn('payment_status', ['Pending', 'Billed'])
                    ->count();
                $kotSequence = $prevKotsCount + 1;
            } elseif ($isRoomDining && $room) {
                $prevRoomKotsCount = PosOrder::where('room_id', $room->id)
                    ->where('order_type', 'Room Dining')
                    ->where('is_kot', true)
                    ->where('status', '!=', 'Cancelled')
                    ->whereIn('payment_status', ['Pending', 'Billed'])
                    ->count();
                $kotSequence = $prevRoomKotsCount + 1;
            } elseif ($validated['order_type'] === 'Takeaway' && $takeawaySessionKey) {
                $prevTwKotsCount = PosOrder::where('takeaway_session_key', $takeawaySessionKey)
                    ->where('is_kot', true)
                    ->where('status', '!=', 'Cancelled')
                    ->whereIn('payment_status', ['Pending', 'Billed'])
                    ->count();
                $kotSequence = $prevTwKotsCount + 1;
            }

            // Reference numbers
            $kotNumber = $this->generateUniqueKotNumber();
            if ($isKot) {
                $orderNumber = $kotNumber;
                $billingType = 'Pending Settlement';
                $paymentStatus = 'Pending';
                $status = 'In Kitchen';
            } else {
                $billSuffix = $isRoomDining ? 'RMF' : 'RF';
                $orderNumber = $this->generateUniqueBillNumber($billSuffix);
                $billingType = $validated['billing_type'] ?? 'Cash Paid';
                $paymentStatus = match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Pending Settlement' => 'Pending',
                    default => 'Paid',
                };
                $status = 'In Kitchen';
            }

            $reqCompanyId = $request->input('company_id') ? (int)$request->input('company_id') : null;
            $companyObj = $reqCompanyId ? \App\Models\Company::find($reqCompanyId) : ($booking?->company ?? $booking?->primaryBooking?->company);
            $companyId = $companyObj?->id ?? $reqCompanyId;
            $companyName = $companyObj?->name;
            $resolvedStoreGstin = $this->resolvePosGstin(
                $validated['customer_gstin'] ?? $request->input('customer_gstin'),
                $companyObj,
                $booking
            );

            // Sync to room_service_orders ONLY for direct Bills (not intermediate KOTs)
            $roomServiceOrderId = null;
            if (!$isKot && $room && $booking) {
                $rsOrderNumber = $orderNumber;

                $rsPaymentStatus = match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Cash Paid', 'Cash' => 'Paid via Cash',
                    'Digital UPI / Card Paid' => 'Paid via UPI/Card',
                    default => 'Paid via ' . $billingType,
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
                if ($uniDiscAmount > 0) {
                    $uLabel = ($uniDiscType === 'amount') ? '₹' . number_format($uniDiscVal, 2) : $uniDiscVal . '%';
                    $instructionsNote .= " [Universal Discount: {$uLabel} (-₹" . number_format($uniDiscAmount, 2) . ")]";
                }

                // Check Company Food Advance for folio charges
                $foodAdvImpact = null;
                if ($billingType === 'Charged to Room Folio') {
                    $foodAdvImpact = FoodAdvanceService::calculateOrderImpact($booking, $taxableSubtotal);
                    if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                        $taxRate = $foodAdvImpact['gst_rate'];
                        $taxAmount = $foodAdvImpact['gst_amount'];
                        $totalAmount = max(0, round($taxableSubtotal + $taxAmount - $uniDiscAmount, 2));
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
                    'customer_gstin' => $resolvedStoreGstin,
                    'privilege_card_no' => $privCardNo,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                    'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                    'discount_amount' => $discountAmount,
                    'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                    'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                    'universal_discount_amount' => $uniDiscAmount,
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
                'kot_number' => $kotNumber,
                'kot_sequence' => $kotSequence,
                'table_number' => $finalTableString ?: ($takeawayNote ? ('Takeaway: ' . $takeawayNote) : null),
                'table_id' => $tableRecord?->id,
                'takeaway_session_key' => $takeawaySessionKey,
                'takeaway_note' => $takeawayNote,
                'room_id' => $room?->id,
                'booking_id' => $booking?->id,
                'company_id' => $companyId,
                'company_name' => $companyName,
                'customer_name' => $customerName,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_gstin' => $resolvedStoreGstin,
                'privilege_card_no' => $privCardNo,
                'room_number' => $roomNumber,
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                'discount_amount' => $discountAmount,
                'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                'universal_discount_amount' => $uniDiscAmount,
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

                // Direct Kitchen Store Deduction (Plates and Raw Ingredients with unit conversion)
                if (!empty($item['pos_item_id'])) {
                    $posDish = PosItem::lockForUpdate()->find($item['pos_item_id']);
                    if ($posDish) {
                        KitchenStockService::deductStockForOrderItem(
                            $posDish,
                            (int) $item['quantity'],
                            $orderNumber,
                            'POS Auto Kitchen Deduction'
                        );
                    }
                }
            }

            $posOrder->load(['items', 'room', 'booking.guest', 'booking.company', 'tableManage']);
            $posOrder->company_gstin = $resolvedStoreGstin;

            $successMsg = '';
            if ($isKot) {
                $destName = $finalTableString ?: ($roomNumber ? "Room {$roomNumber}" : ($takeawayNote ? "Takeaway ({$takeawayNote})" : 'Takeaway'));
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

            $tSessions = $this->buildTableSessionsMap();
            $rSessions = $this->buildRoomSessionsMap();
            $twSessions = $this->buildTakeawaySessionsMap();
            $unsettledList = $this->buildUnsettledBillsList($tSessions, $rSessions, $twSessions);

            ActivityLog::record('POS', $isKot ? 'kot_created' : 'order_created', $successMsg, $orderNumber, $posOrder, null, [
                'order_number' => $orderNumber,
                'order_type' => $validated['order_type'] ?? null,
                'table' => $finalTableString ?: null,
                'room' => $roomNumber ?: null,
                'customer_name' => $customerName,
                'billing_type' => $billingType,
                'total_amount' => (float)$totalAmount,
                'items_count' => $posOrder->items()->count(),
            ]);

            \App\Services\StaffLogService::record('pos', $isKot ? "Generated KOT #{$kotSequence} ({$orderNumber})" : "Placed POS Order {$orderNumber}", [
                'reference_no' => $orderNumber,
                'room_number'  => $roomNumber ?? ($tableRecord?->table_number ?? null),
                'guest_name'   => $customerName ?? null,
                'amount'       => $totalAmount,
                'details'      => $successMsg,
            ]);

            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'order' => $posOrder,
                'is_kot' => $isKot,
                'kot_sequence' => $kotSequence,
                'table_id' => $tableRecord?->id,
                'room_id' => $room?->id,
                'takeaway_session_key' => $takeawaySessionKey,
                'tableSessions' => $tSessions,
                'roomSessions' => $rSessions,
                'takeawaySessions' => $twSessions,
                'unsettledBills' => $unsettledList,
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
            'is_billed' => $sess['is_billed'] ?? false,
            'generated_bill_id' => $sess['generated_bill_id'] ?? null,
            'generated_bill_number' => $sess['generated_bill_number'] ?? null,
            'company_id' => $sess['company_id'] ?? null,
            'company_name' => $sess['company_name'] ?? null,
            'session' => $sess,
        ]);
    }

    /**
     * Resolve GSTIN from explicit input, KOT, Company master, or Booking/Guest.
     */
    private function resolvePosGstin(?string $explicitGstin, ?\App\Models\Company $companyObj, ?Booking $booking, ?PosOrder $fallbackOrder = null): ?string
    {
        $candidates = [
            $explicitGstin,
            $fallbackOrder?->customer_gstin,
            $companyObj?->gstin,
            $booking?->company?->gstin,
            $booking?->primaryBooking?->company?->gstin,
            $booking?->company_gst,
            $booking?->new_company_gstin,
            $booking?->primaryBooking?->company_gst,
            $booking?->primaryBooking?->new_company_gstin,
            $booking?->guest?->company_gst,
        ];
        foreach ($candidates as $val) {
            $trim = trim((string)($val ?? ''));
            if ($trim !== '') {
                return $trim;
            }
        }
        return null;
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
            'action' => 'nullable|in:generate_bill,settle',
            'billing_type' => ['nullable', Rule::in($this->allowedBillingTypes())],
            'room_id' => 'nullable|integer|exists:rooms,id',
            'company_id' => 'nullable|integer|exists:companies,id',
            'company_name' => 'nullable|string|max:191',
            'company_address' => 'nullable|string|max:500',
            'customer_gstin' => 'nullable|string|max:30',
            'special_instructions' => 'nullable|string|max:500',
        ]);

        $action = $validated['action'] ?? 'settle';
        $isGenerateOnly = ($action === 'generate_bill');
        $billingType = $validated['billing_type'] ?? ($isGenerateOnly ? 'Pending Settlement' : 'Cash Paid');
        if (!$isGenerateOnly && $billingType === 'Pending Settlement') {
            $billingType = 'Cash Paid';
        }

        return DB::transaction(function () use ($validated, $table, $request, $isGenerateOnly, $billingType) {
            $existingGenBill = PosOrder::where('table_id', $table->id)
                ->where('is_kot', false)
                ->where('status', 'Bill Generated')
                ->where('payment_status', 'Pending')
                ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company', 'kotOrders.items'])
                ->latest('id')
                ->first();

            $activeKots = PosOrder::where('table_id', $table->id)
                ->where('is_kot', true)
                ->whereNull('parent_order_id')
                ->where('status', '!=', 'Cancelled')
                ->where('payment_status', 'Pending')
                ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company'])
                ->orderBy('id', 'asc')
                ->get();

            if ($activeKots->isEmpty() && !$existingGenBill) {
                return response()->json([
                    'success' => false,
                    'message' => "No active running KOTs found on Table {$table->table_number} ({$table->table_name}).",
                ], 422);
            }

            $allKots = $existingGenBill
                ? $existingGenBill->kotOrders->concat($activeKots)->unique('id')->values()
                : $activeKots;
            $firstKot = $allKots->first() ?? $existingGenBill;

            $orderType = $firstKot->order_type ?: 'Table Dine-in';
            $roomId = $firstKot->room_id;
            $bookingId = $firstKot->booking_id;
            $customerName = $firstKot->customer_name;
            $customerPhone = $firstKot->customer_phone;
            $roomNumber = $firstKot->room_number;
            $finalTableString = $table->table_number . ' (' . $table->table_name . ')';

            $roomOverridden = false;
            if (!$isGenerateOnly && $request->has('room_id')) {
                $requestedRoomId = $request->filled('room_id') ? (int) $request->input('room_id') : null;
                $resolveActiveRoomBooking = static function (int $rId) {
                    return Booking::with(['guest', 'company', 'primaryBooking.guest', 'primaryBooking.company'])
                        ->where('room_id', $rId)
                        ->whereIn('status', ['Checked In', 'Stay Over'])
                        ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
                        ->latest('id')
                        ->first();
                };
                if ($requestedRoomId !== ($roomId ? (int) $roomId : null)) {
                    $roomOverridden = true;
                    if ($requestedRoomId) {
                        $pickedRoom = Room::find($requestedRoomId);
                        $roomId = $pickedRoom?->id;
                        $roomNumber = $pickedRoom?->room_number;
                        $activeRoomBooking = $resolveActiveRoomBooking($requestedRoomId);
                        $bookingId = $activeRoomBooking?->id;
                        $pickedGuestName = trim((string)($activeRoomBooking?->primaryBooking?->guest?->guest_name ?? ($activeRoomBooking?->guest?->guest_name ?? '')));
                        if ($pickedGuestName !== '' && (empty($customerName) || str_contains($customerName, 'Walk-in') || str_ends_with($customerName, 'Guest'))) {
                            $customerName = $pickedGuestName;
                        }
                        $pickedGuestPhone = $activeRoomBooking?->primaryBooking?->guest?->mobile ?? $activeRoomBooking?->guest?->mobile ?? null;
                        if (!empty($pickedGuestPhone) && empty($customerPhone)) {
                            $customerPhone = $pickedGuestPhone;
                        }
                    } else {
                        $roomId = null;
                        $bookingId = null;
                        $roomNumber = null;
                        $customerName = "Table {$table->table_number} Guest";
                        $customerPhone = null;
                    }
                } elseif ($requestedRoomId && !$bookingId) {
                    $activeRoomBooking = $resolveActiveRoomBooking($requestedRoomId);
                    $bookingId = $activeRoomBooking?->id;
                }
            }

            if (!$isGenerateOnly && $billingType === 'Charged to Room Folio' && !$roomId) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot attach bill to Room Folio because no room was linked to this table! Please choose Cash or UPI.",
                ], 422);
            }

            $consolidatedMap = [];
            $subtotal = 0;

            $sources = collect();
            if ($existingGenBill) {
                $sources->push($existingGenBill);
            }
            foreach ($activeKots as $ak) {
                $sources->push($ak);
            }

            foreach ($sources as $srcOrder) {
                foreach ($srcOrder->items as $it) {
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

            $room = $roomId ? Room::find($roomId) : null;
            $booking = $bookingId ? Booking::with(['guest', 'company', 'primaryBooking.company'])->find($bookingId) : null;

            $reqCompanyId = $request->has('company_id')
                ? ($request->filled('company_id') ? (int)$request->input('company_id') : null)
                : ($roomOverridden ? null : ($existingGenBill?->company_id ?: ($allKots->first(fn($k) => !empty($k->company_id))?->company_id)));
            [$companyObj, $companyId, $companyName, $customerGstin] = $this->resolveOrCreateSettlementCompany(
                $request,
                $reqCompanyId,
                $booking,
                $roomOverridden ? null : ($existingGenBill ?? $firstKot),
                !$roomOverridden ? ($existingGenBill?->company_name ?: ($allKots->first(fn($k) => !empty($k->company_name))?->company_name)) : null,
                $isGenerateOnly
            );

            $subtotal = round($subtotal);
            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            $hasPosPrivilege = filter_var($request->input('has_privilege_card'), FILTER_VALIDATE_BOOLEAN);
            $privCardNo = $hasPosPrivilege ? (trim((string)$request->input('privilege_card_no', '')) ?: null) : null;
            $posFoodDiscVal = (float)$request->input('food_discount_value', 0);

            $kotWithPriv = $existingGenBill && ((float)$existingGenBill->discount_amount > 0 || !empty($existingGenBill->privilege_card_no))
                ? $existingGenBill
                : $allKots->first(fn($k) => !empty($k->privilege_card_no) || (float)$k->discount_amount > 0);
            if (!$privCardNo && $kotWithPriv?->privilege_card_no) {
                $privCardNo = $kotWithPriv->privilege_card_no;
            }

            if ($posFoodDiscVal > 0) {
                $foodDiscType = $request->input('food_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage';
                $foodDiscVal = $posFoodDiscVal;
                $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
            } elseif ($kotWithPriv && (float)$kotWithPriv->discount_amount > 0) {
                $foodDiscType = $kotWithPriv->discount_type ?: 'percentage';
                if ($foodDiscType === 'amount') {
                    $foodDiscVal = (float)$kotWithPriv->discount_amount;
                    $discountAmount = min($subtotal, round($foodDiscVal));
                } else {
                    $foodDiscVal = (float)$kotWithPriv->discount_percentage;
                    $discountAmount = round($subtotal * ($foodDiscVal / 100));
                }
            } elseif ($booking) {
                $primaryB = $booking->primaryBooking ?? $booking;
                $foodDiscType = $booking->food_discount ?? $primaryB->food_discount;
                $foodDiscVal = (float)($booking->food_value ?? ($primaryB->food_value ?? 0));
                $comp = $booking->company ?? $primaryB->company;
                if ($foodDiscVal <= 0 && $comp) {
                    $foodDiscType = $comp->food_discount ?? 'percentage';
                    $foodDiscVal = (float)($comp->food_value ?? 0);
                }
                if ($foodDiscVal > 0) {
                    if (!$roomOverridden && (!empty($room) || $billingType === 'Charged to Room Folio')) {
                        $discountAmount = 0.0;
                    } else {
                        $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
                    }
                }
            }

            $discountAmount = round($discountAmount);
            $taxableSubtotal = max(0, round($subtotal - $discountAmount));
            $taxRate = (float) AppSetting::get('default_gst_pos', 5.00);
            $taxAmount = round($taxableSubtotal * ($taxRate / 100));
            $grossTotal = round($taxableSubtotal + $taxAmount);

            $foodAdvImpact = null;
            $advanceCoveredAmount = 0.00;
            $folioChargedAmount = $grossTotal;

            if (!$isGenerateOnly && $billingType === 'Charged to Room Folio' && $booking) {
                $foodAdvImpact = FoodAdvanceService::calculateOrderImpact($booking, $taxableSubtotal);
                if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                    $taxRate = $foodAdvImpact['gst_rate'];
                    $taxAmount = $foodAdvImpact['gst_amount'];
                    $grossTotal = round($taxableSubtotal + $taxAmount, 0);
                    $advanceCoveredAmount = round($foodAdvImpact['covered_amount'], 0);
                    $folioChargedAmount = round($foodAdvImpact['charged_total'], 0);
                }
            }

            $uniDiscType = null;
            $uniDiscVal = (float) $request->input('universal_discount_value', 0);
            if ($uniDiscVal <= 0 && $existingGenBill && (float)$existingGenBill->universal_discount_amount > 0) {
                $uniDiscType = $existingGenBill->universal_discount_type ?: 'percentage';
                $uniDiscVal = (float)$existingGenBill->universal_discount_value;
            }
            $uniDiscAmount = 0.0;
            if ($uniDiscVal > 0 && $grossTotal > 0) {
                $uniDiscType = ($uniDiscType ?: ($request->input('universal_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage'));
                $uniDiscAmount = ($uniDiscType === 'amount') ? min($grossTotal, round($uniDiscVal)) : min($grossTotal, round($grossTotal * ($uniDiscVal / 100)));
            }

            $totalAmount = max(0, round($grossTotal - $uniDiscAmount));
            $folioChargedAmount = max(0, round($folioChargedAmount - $uniDiscAmount));

            $billSuffix = ($orderType === 'Room Dining' || !empty($roomId)) ? 'RMF' : 'RF';
            $billNumber = $existingGenBill ? $existingGenBill->order_number : $this->generateUniqueBillNumber($billSuffix);

            $paymentStatus = $isGenerateOnly
                ? 'Pending'
                : match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Pending Settlement' => 'Pending',
                    default => 'Paid',
                };
            $orderStatus = $isGenerateOnly ? 'Bill Generated' : 'Completed';

            $roomServiceOrderId = $existingGenBill?->room_service_order_id;
            if (!$isGenerateOnly && $room && $booking) {
                $rsOrderNumber = $billNumber;
                $rsPaymentStatus = match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Cash Paid', 'Cash' => 'Paid via Cash',
                    'Digital UPI / Card Paid' => 'Paid via UPI/Card',
                    default => 'Paid via ' . $billingType,
                };
                $rsOrderStatus = ($billingType === 'Charged to Room Folio') ? 'Delivered' : 'Completed';

                $instructionsNote = ($billingType === 'Charged to Room Folio')
                    ? 'POS Dine-in Final Bill (Folio - ' . $allKots->count() . ' KOTs Combined): '
                    : 'POS Dine-in Final Bill (' . $billingType . ' - Settled on Spot): ';
                $instructionsNote .= '[' . $finalTableString . '] ' . ($validated['special_instructions'] ?? 'None');

                if ($discountAmount > 0) {
                    $discLabel = ($foodDiscType === 'amount') ? '₹' . number_format($foodDiscVal, 2) : $foodDiscVal . '%';
                    $instructionsNote .= " [Food Discount: {$discLabel} (-₹" . number_format($discountAmount, 2) . ")]";
                }
                if ($uniDiscAmount > 0) {
                    $uLabel = ($uniDiscType === 'amount') ? '₹' . number_format($uniDiscVal, 2) : $uniDiscVal . '%';
                    $instructionsNote .= " [Universal Discount: {$uLabel} (-₹" . number_format($uniDiscAmount, 2) . ")]";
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
                    'customer_gstin' => $customerGstin,
                    'privilege_card_no' => $privCardNo,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                    'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                    'discount_amount' => $discountAmount,
                    'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                    'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                    'universal_discount_amount' => $uniDiscAmount,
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

            $billAttributes = [
                'order_number' => $billNumber,
                'order_type' => $orderType,
                'is_kot' => false,
                'kot_number' => null,
                'kot_sequence' => 1,
                'table_number' => $finalTableString,
                'table_id' => $table->id,
                'room_id' => $roomId,
                'booking_id' => $bookingId,
                'company_id' => $companyId,
                'company_name' => $companyName,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_gstin' => $customerGstin,
                'privilege_card_no' => $privCardNo,
                'room_number' => $roomNumber,
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                'discount_amount' => $discountAmount,
                'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                'universal_discount_amount' => $uniDiscAmount,
                'tax_percentage' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'billing_type' => $billingType,
                'payment_status' => $paymentStatus,
                'status' => $orderStatus,
                'server_name' => 'Debashis Roy (Cashier)',
                'special_instructions' => $validated['special_instructions'] ?? ("Consolidated bill for {$allKots->count()} KOTs"),
                'room_service_order_id' => $roomServiceOrderId,
            ];

            if ($existingGenBill) {
                $existingGenBill->update($billAttributes);
                if ($activeKots->isNotEmpty()) {
                    $existingGenBill->items()->delete();
                    foreach ($consolidatedItems as $ci) {
                        PosOrderItem::create([
                            'pos_order_id' => $existingGenBill->id,
                            'pos_item_id' => $ci['pos_item_id'] ?? null,
                            'item_name' => $ci['name'],
                            'unit_price' => $ci['price'],
                            'quantity' => $ci['quantity'],
                            'line_total' => $ci['line_total'],
                            'instructions' => $ci['instructions'] ?? null,
                        ]);
                    }
                }
                $masterBill = $existingGenBill->fresh();
            } else {
                $masterBill = PosOrder::create($billAttributes);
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
            }

            foreach ($activeKots as $kot) {
                $kot->update([
                    'parent_order_id' => $masterBill->id,
                    'payment_status' => $isGenerateOnly ? 'Billed' : 'Settled',
                    'status' => 'Completed',
                ]);
            }
            if (!$isGenerateOnly && $existingGenBill) {
                PosOrder::where('parent_order_id', $masterBill->id)->update([
                    'payment_status' => 'Settled',
                    'status' => 'Completed',
                ]);
            }

            if (!$isGenerateOnly) {
                $table->update(['status' => 'available']);
            } elseif ($table->status !== 'booked') {
                $table->update(['status' => 'booked']);
            }

            $masterBill->load(['items', 'room', 'booking.guest', 'booking.company', 'tableManage', 'kotOrders']);
            $masterBill->company_gstin = $customerGstin;

            if ($isGenerateOnly) {
                $successMsg = "Bill {$billNumber} (₹" . number_format($totalAmount, 2) . ") generated for {$table->table_number}. Pending Settlement.";
            } elseif ($billingType === 'Charged to Room Folio') {
                $successMsg = "Table {$table->table_number} Bill ({$billNumber}) of ₹" . number_format($totalAmount, 2) . " successfully posted to Room {$roomNumber} Folio! Table is now Available.";
            } else {
                $successMsg = $room
                    ? "Table {$table->table_number} Bill ({$billNumber}) of ₹" . number_format($totalAmount, 2) . " settled via {$billingType} and recorded under Room {$roomNumber}! Table is now Available."
                    : "Table {$table->table_number} Bill ({$billNumber}) of ₹" . number_format($totalAmount, 2) . " successfully settled via {$billingType}! Table is now Available.";
            }

            $tSessions = $this->buildTableSessionsMap();
            $rSessions = $this->buildRoomSessionsMap();
            $twSessions = $this->buildTakeawaySessionsMap();

            ActivityLog::record('POS', $isGenerateOnly ? 'table_bill_generated' : 'table_bill_settled', $successMsg, $billNumber, $masterBill, [
                'kots_count' => $allKots->count(),
                'table' => $table->table_number,
                'prev_payment_status' => 'Unsettled',
            ], [
                'bill_number' => $billNumber,
                'billing_type' => $billingType,
                'total_amount' => (float)$totalAmount,
                'payment_status' => $masterBill->payment_status,
            ]);

            \App\Services\StaffLogService::record('pos', ($isGenerateOnly ? 'Generated' : 'Settled') . " Table Bill {$billNumber}", [
                'reference_no' => $billNumber,
                'room_number'  => $roomNumber ?? $table->table_number,
                'guest_name'   => $customerName ?? null,
                'amount'       => $totalAmount,
                'details'      => $successMsg,
            ]);

            return response()->json([
                'success' => true,
                'is_billed_only' => $isGenerateOnly,
                'message' => $successMsg,
                'bill' => $masterBill,
                'table' => $table->fresh(),
                'kots_count' => $allKots->count(),
                'tableSessions' => $tSessions,
                'roomSessions' => $rSessions,
                'takeawaySessions' => $twSessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tSessions, $rSessions, $twSessions),
                'companies' => \App\Models\Company::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'gstin', 'address', 'food_discount', 'food_value']),
            ]);
        });
    }

    /**
     * Resolve an existing Company/GST record or auto-create a new Company during settlement when new details are entered.
     */
    private function resolveOrCreateSettlementCompany(
        Request $request,
        ?int $reqCompanyId,
        ?Booking $booking,
        ?PosOrder $fallbackOrder = null,
        ?string $fallbackCompanyName = null,
        bool $isGenerateOnly = false
    ): array {
        $companyObj = $reqCompanyId
            ? \App\Models\Company::find($reqCompanyId)
            : ($booking?->company ?? $booking?->primaryBooking?->company);

        $inpName = trim((string) $request->input('company_name', ''));
        $inpGstin = strtoupper(trim((string) $request->input('customer_gstin', '')));
        $inpAddress = trim((string) $request->input('company_address', ''));

        if (!$companyObj && ($inpName !== '' || $inpGstin !== '')) {
            if ($inpGstin !== '') {
                $companyObj = \App\Models\Company::whereRaw('UPPER(gstin) = ?', [$inpGstin])->first();
            }
            if (!$companyObj && $inpName !== '') {
                $companyObj = \App\Models\Company::whereRaw('LOWER(name) = ?', [strtolower($inpName)])->first();
            }
            if (!$companyObj && $inpName !== '' && !$isGenerateOnly) {
                $companyObj = \App\Models\Company::create([
                    'name' => $inpName,
                    'gstin' => $inpGstin !== '' ? $inpGstin : null,
                    'address' => $inpAddress !== '' ? $inpAddress : null,
                    'status' => 'Active',
                ]);
            }
        }

        $companyId = $companyObj?->id ?? $reqCompanyId;
        $companyName = $companyObj?->name ?? ($inpName !== '' ? $inpName : ($fallbackCompanyName ?: ($booking?->company_name ?: $booking?->primaryBooking?->company_name)));
        $customerGstin = $this->resolvePosGstin(
            $inpGstin !== '' ? $inpGstin : null,
            $companyObj,
            $booking,
            $fallbackOrder
        );

        return [$companyObj, $companyId, $companyName, $customerGstin];
    }

    /**
     * Get order details for KOT ticket and thermal print slip.
     */
    public function getOrderDetails(PosOrder $order)
    {
        $order->load(['items', 'room', 'booking.guest', 'booking.company', 'tableManage', 'kotOrders.items']);
        $compObj = $order->company_id ? \App\Models\Company::find($order->company_id) : ($order->booking?->company ?? null);
        $order->company_gstin = $this->resolvePosGstin($order->customer_gstin, $compObj, $order->booking, $order);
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

            $oldStatus = $order->status;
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

            ActivityLog::record('POS', 'order_status_updated', "Order #{$order->order_number} status changed from '{$oldStatus}' to '{$validated['status']}'.", $order->order_number, $order, [
                'status' => $oldStatus,
            ], [
                'status' => $validated['status'],
            ]);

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
     * Update Guest Name, Phone, Company Name & Customer GSTIN on a POS Order / Bill.
     */
    public function updateOrderGuestDetails(Request $request, PosOrder $order)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:40',
            'company_name' => 'nullable|string|max:150',
            'customer_gstin' => 'nullable|string|max:30',
        ]);

        try {
            $customerName = isset($validated['customer_name']) && trim((string) $validated['customer_name']) !== ''
                ? trim((string) $validated['customer_name'])
                : null;
            $companyName = isset($validated['company_name']) && trim((string) $validated['company_name']) !== ''
                ? trim((string) $validated['company_name'])
                : null;
            $customerGstin = isset($validated['customer_gstin']) && trim((string) $validated['customer_gstin']) !== ''
                ? strtoupper(trim((string) $validated['customer_gstin']))
                : null;

            $payload = [
                'customer_name' => $customerName,
                'company_name' => $companyName,
                'customer_gstin' => $customerGstin,
            ];

            if ($request->has('customer_phone')) {
                $payload['customer_phone'] = isset($validated['customer_phone']) && trim((string) $validated['customer_phone']) !== ''
                    ? trim((string) $validated['customer_phone'])
                    : null;
            }

            $oldGuestVals = $order->only(['customer_name', 'customer_phone', 'company_name', 'customer_gstin']);
            $order->update($payload);

            // Keep child KOTs in sync with edited guest/GST info
            PosOrder::where('parent_order_id', $order->id)->update($payload);

            ActivityLog::record('POS', 'order_guest_updated', "Guest/GST details updated for {$order->order_number}.", $order->order_number, $order, $oldGuestVals, $order->only(['customer_name', 'customer_phone', 'company_name', 'customer_gstin']));

            return response()->json([
                'success' => true,
                'message' => "Guest & GST details updated for {$order->order_number}.",
                'order' => $order->fresh(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('POS updateOrderGuestDetails error: ' . $e->getMessage(), [
                'order_id' => $order->id ?? null,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update guest details: ' . $e->getMessage(),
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

        $oldTableStatus = $table->status;
        $status = $validated['status'];

        $table->update([
            'status' => $status,
        ]);

        ActivityLog::record('POS', 'table_status_updated', "Table {$table->table_number} status changed from '{$oldTableStatus}' to '{$status}'.", $table->table_number, $table, [
            'status' => $oldTableStatus,
        ], [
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

        ActivityLog::record('POS', 'menu_item_created', "POS menu item '{$item->name}' created.", $item->code ?: $item->name, $item, null, $item->only(['name', 'code', 'category', 'price', 'status']));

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

        $oldItemVals = $item->only(['name', 'code', 'category', 'price', 'status']);
        $item->update($validated);

        ActivityLog::record('POS', 'menu_item_updated', "POS menu item '{$item->name}' updated.", $item->code ?: $item->name, $item, $oldItemVals, $item->only(['name', 'code', 'category', 'price', 'status']));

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
        $oldItemVals = $item->only(['id', 'name', 'code', 'category', 'price', 'status']);
        $item->delete();
        ActivityLog::record('POS', 'menu_item_deleted', "POS menu item '{$oldItemVals['name']}' deleted.", $oldItemVals['code'] ?? $oldItemVals['name'], null, $oldItemVals, null);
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
                $q->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company'])->orderBy('id', 'asc');
            }])->orderBy('id', 'asc')->get();
        }

        $generatedBillsByTable = PosOrder::where('is_kot', false)
            ->where('status', 'Bill Generated')
            ->where('payment_status', 'Pending')
            ->whereNotNull('table_id')
            ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company', 'kotOrders.items'])
            ->latest('id')
            ->get()
            ->groupBy('table_id');

        $tableSessions = [];
        foreach ($allTables as $tbl) {
            $kots = $tbl->activeKots;
            $genBill = ($generatedBillsByTable[$tbl->id] ?? collect())->first();
            if ($kots->isNotEmpty() || $genBill !== null) {
                $displayKots = $genBill
                    ? $genBill->kotOrders->concat($kots)->unique('id')->values()
                    : $kots;
                $firstKot = $displayKots->first() ?? $genBill;

                $allItems = collect();
                $consolidatedMap = [];
                $subtotal = 0;

                $itemSources = collect();
                if ($genBill) {
                    $itemSources->push($genBill);
                }
                foreach ($kots as $k) {
                    $itemSources->push($k);
                }

                foreach ($itemSources as $src) {
                    foreach ($src->items as $it) {
                        $lineTotal = (float) $it->line_total;
                        $subtotal += $lineTotal;

                        $allItems->push([
                            'id' => $it->id,
                            'pos_item_id' => $it->pos_item_id,
                            'kot_id' => $src->id,
                            'kot_number' => $src->order_number,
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
                            $discountAmount = 0.0;
                        } else {
                            $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, $foodDiscVal) : round($subtotal * ($foodDiscVal / 100), 2);
                        }
                    }
                }

                $subtotal = round($subtotal);
                $taxableSubtotal = max(0, round($subtotal - $discountAmount));
                $taxAmount = round($taxableSubtotal * ($defaultGstPos / 100));
                $totalAmount = round($taxableSubtotal + $taxAmount);

                $kotPriv = $genBill && ((float)$genBill->discount_amount > 0 || !empty($genBill->privilege_card_no))
                    ? $genBill
                    : $displayKots->first(fn($k) => !empty($k->privilege_card_no) || (float)$k->discount_amount > 0);
                if ($kotPriv && (float)$kotPriv->discount_amount > 0) {
                    $foodDiscType = $kotPriv->discount_type ?: 'percentage';
                    $foodDiscVal = $foodDiscType === 'amount' ? (float)$kotPriv->discount_amount : (float)$kotPriv->discount_percentage;
                    $discountAmount = $foodDiscType === 'amount' ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
                    $taxableSubtotal = max(0, round($subtotal - $discountAmount));
                    $taxAmount = round($taxableSubtotal * ($defaultGstPos / 100));
                    $totalAmount = round($taxableSubtotal + $taxAmount);
                }

                $firstCreated = $firstKot->created_at;
                $elapsedMins = $firstCreated ? max(0, (int)$firstCreated->diffInMinutes(now())) : 0;
                $elapsedHm = sprintf('%d:%02d', intdiv($elapsedMins, 60), $elapsedMins % 60);

                $compId = $genBill?->company_id ?: ($displayKots->first(fn($k) => !empty($k->company_id))?->company_id);
                $compObj = $compId ? \App\Models\Company::find($compId) : ($booking?->company ?? $booking?->primaryBooking?->company);
                $resolvedGstin = $this->resolvePosGstin($genBill?->customer_gstin, $compObj, $booking, $firstKot);

                $tableSessions[$tbl->id] = [
                    'table_id' => $tbl->id,
                    'table_number' => $tbl->table_number,
                    'table_name' => $tbl->table_name,
                    'order_type' => $firstKot->order_type,
                    'room_id' => $firstKot->room_id,
                    'room_number' => $firstKot->room_number,
                    'booking_id' => $firstKot->booking_id,
                    'company_id' => $compObj?->id ?? $compId,
                    'company_name' => $compObj?->name ?? ($genBill?->company_name ?: ($booking?->company_name ?: $booking?->primaryBooking?->company_name)),
                    'company_address' => $compObj?->address ?? ($booking?->company_address ?? $booking?->primaryBooking?->company_address ?? ''),
                    'customer_name' => $firstKot->customer_name,
                    'customer_phone' => $firstKot->customer_phone,
                    'customer_gstin' => $resolvedGstin,
                    'privilege_card_no' => $kotPriv?->privilege_card_no,
                    'is_billed' => $genBill !== null,
                    'generated_bill_id' => $genBill?->id,
                    'generated_bill_number' => $genBill?->order_number,
                    'first_kot_at' => $firstCreated?->toIso8601String(),
                    'elapsed_hm' => $elapsedHm,
                    'kots_count' => $displayKots->count(),
                    'kots' => $displayKots->map(function ($k) {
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
     * Build active running Room Dining KOT sessions map keyed by room_id
     */
    public function buildRoomSessionsMap($defaultGstPos = null): array
    {
        if ($defaultGstPos === null) {
            $defaultGstPos = (float) AppSetting::get('default_gst_pos', 5.00);
        }

        $activeRoomKots = PosOrder::where('order_type', 'Room Dining')
            ->where('is_kot', true)
            ->whereNull('parent_order_id')
            ->where('status', '!=', 'Cancelled')
            ->where('payment_status', 'Pending')
            ->whereNotNull('room_id')
            ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company'])
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('room_id');

        $genRoomBills = PosOrder::where('order_type', 'Room Dining')
            ->where('is_kot', false)
            ->where('status', 'Bill Generated')
            ->where('payment_status', 'Pending')
            ->whereNotNull('room_id')
            ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company', 'kotOrders.items'])
            ->latest('id')
            ->get()
            ->groupBy('room_id');

        $allRoomIds = $activeRoomKots->keys()->merge($genRoomBills->keys())->unique();

        $roomSessions = [];
        foreach ($allRoomIds as $roomId) {
            $kots = $activeRoomKots[$roomId] ?? collect();
            $genBill = ($genRoomBills[$roomId] ?? collect())->first();
            if ($kots->isEmpty() && $genBill === null) continue;

            $displayKots = $genBill
                ? $genBill->kotOrders->concat($kots)->unique('id')->values()
                : $kots;
            $firstKot = $displayKots->first() ?? $genBill;

            $allItems = collect();
            $consolidatedMap = [];
            $subtotal = 0;

            $itemSources = collect();
            if ($genBill) {
                $itemSources->push($genBill);
            }
            foreach ($kots as $k) {
                $itemSources->push($k);
            }

            foreach ($itemSources as $src) {
                foreach ($src->items as $it) {
                    $lineTotal = (float) $it->line_total;
                    $subtotal += $lineTotal;

                    $allItems->push([
                        'id' => $it->id,
                        'pos_item_id' => $it->pos_item_id,
                        'kot_id' => $src->id,
                        'kot_number' => $src->order_number,
                        'item_name' => $it->item_name,
                        'unit_price' => (float) $it->unit_price,
                        'quantity' => (int) $it->quantity,
                        'line_total' => $lineTotal,
                        'instructions' => $it->instructions,
                    ]);

                    $key = $it->item_name . '_' . (float) $it->unit_price;
                    if (!isset($consolidatedMap[$key])) {
                        $consolidatedMap[$key] = [
                            'pos_item_id' => $it->pos_item_id,
                            'item_name' => $it->item_name,
                            'unit_price' => (float) $it->unit_price,
                            'quantity' => 0,
                            'line_total' => 0.0,
                            'instructions' => $it->instructions,
                        ];
                    }
                    $consolidatedMap[$key]['quantity'] += (int) $it->quantity;
                    $consolidatedMap[$key]['line_total'] += $lineTotal;
                }
            }

            $subtotal = round($subtotal);
            $kotPriv = $genBill && ((float)$genBill->discount_amount > 0 || !empty($genBill->privilege_card_no))
                ? $genBill
                : $displayKots->first(fn($k) => !empty($k->privilege_card_no) || (float) $k->discount_amount > 0);
            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            if ($kotPriv && (float) $kotPriv->discount_amount > 0) {
                $foodDiscType = $kotPriv->discount_type ?: 'percentage';
                $foodDiscVal = $foodDiscType === 'amount' ? (float) $kotPriv->discount_amount : (float) $kotPriv->discount_percentage;
                $discountAmount = $foodDiscType === 'amount' ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
            }

            $taxable = max(0, round($subtotal - $discountAmount));
            $taxAmount = round($taxable * ($defaultGstPos / 100));
            $totalAmount = round($taxable + $taxAmount);

            $booking = $firstKot->booking;
            $compId = $genBill?->company_id ?: ($displayKots->first(fn($k) => !empty($k->company_id))?->company_id);
            $compObj = $compId ? \App\Models\Company::find($compId) : ($booking?->company ?? $booking?->primaryBooking?->company);
            $resolvedGstin = $this->resolvePosGstin($genBill?->customer_gstin, $compObj, $booking, $firstKot);

            $roomSessions[$roomId] = [
                'room_id' => (int) $roomId,
                'room_number' => $firstKot->room_number ?: ($firstKot->room?->room_number ?? ''),
                'booking_id' => $firstKot->booking_id,
                'company_id' => $compObj?->id ?? $compId,
                'company_name' => $compObj?->name ?? ($genBill?->company_name ?: ($booking?->company_name ?: $booking?->primaryBooking?->company_name)),
                'company_address' => $compObj?->address ?? ($booking?->company_address ?? $booking?->primaryBooking?->company_address ?? ''),
                'customer_name' => $firstKot->customer_name,
                'customer_phone' => $firstKot->customer_phone,
                'customer_gstin' => $resolvedGstin,
                'privilege_card_no' => $kotPriv?->privilege_card_no,
                'is_billed' => $genBill !== null,
                'generated_bill_id' => $genBill?->id,
                'generated_bill_number' => $genBill?->order_number,
                'kots_count' => $displayKots->count(),
                'kots' => $displayKots->map(function ($k) {
                    return [
                        'id' => $k->id,
                        'order_number' => $k->order_number,
                        'time' => $k->created_at->format('h:i A'),
                        'items_count' => $k->items->sum('quantity'),
                        'subtotal' => (float) $k->subtotal,
                        'special_instructions' => $k->special_instructions,
                        'items' => $k->items->map(function ($it) {
                            return [
                                'id' => $it->id,
                                'pos_item_id' => $it->pos_item_id,
                                'item_name' => $it->item_name,
                                'unit_price' => (float) $it->unit_price,
                                'quantity' => (int) $it->quantity,
                                'line_total' => (float) $it->line_total,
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

        return $roomSessions;
    }

    /**
     * Get active Room Dining KOT session details
     */
    public function getRoomSession(Room $room)
    {
        $sessions = $this->buildRoomSessionsMap();
        return response()->json([
            'success' => true,
            'room' => $room,
            'session' => $sessions[$room->id] ?? null,
        ]);
    }

    /**
     * Generate OR Settle a single consolidated RMF Bill for all running KOTs in a Room
     */
    public function settleRoomBill(Request $request, Room $room)
    {
        $validated = $request->validate([
            'action' => 'nullable|in:generate_bill,settle',
            'billing_type' => ['nullable', Rule::in($this->allowedBillingTypes())],
            'room_id' => 'nullable|integer|exists:rooms,id',
            'company_id' => 'nullable|integer|exists:companies,id',
            'company_name' => 'nullable|string|max:191',
            'company_address' => 'nullable|string|max:500',
            'customer_gstin' => 'nullable|string|max:30',
            'special_instructions' => 'nullable|string|max:500',
        ]);

        $action = $validated['action'] ?? 'settle';
        $isGenerateOnly = ($action === 'generate_bill');
        $billingType = $validated['billing_type'] ?? ($isGenerateOnly ? 'Pending Settlement' : 'Charged to Room Folio');
        if (!$isGenerateOnly && $billingType === 'Pending Settlement') {
            $billingType = 'Charged to Room Folio';
        }

        return DB::transaction(function () use ($validated, $billingType, $isGenerateOnly, $room, $request) {
            $existingGenBill = PosOrder::where('room_id', $room->id)
                ->where('order_type', 'Room Dining')
                ->where('is_kot', false)
                ->where('status', 'Bill Generated')
                ->where('payment_status', 'Pending')
                ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company', 'kotOrders.items'])
                ->latest('id')
                ->first();

            $activeKots = PosOrder::where('room_id', $room->id)
                ->where('order_type', 'Room Dining')
                ->where('is_kot', true)
                ->whereNull('parent_order_id')
                ->where('status', '!=', 'Cancelled')
                ->where('payment_status', 'Pending')
                ->with(['items', 'room', 'booking.guest', 'booking.company', 'booking.primaryBooking.company'])
                ->orderBy('id', 'asc')
                ->get();

            if ($activeKots->isEmpty() && !$existingGenBill) {
                return response()->json([
                    'success' => false,
                    'message' => "No active running KOTs found for Room {$room->room_number}.",
                ], 422);
            }

            $allKots = $existingGenBill
                ? $existingGenBill->kotOrders->concat($activeKots)->unique('id')->values()
                : $activeKots;
            $firstKot = $allKots->first() ?? $existingGenBill;

            $bookingId = $firstKot->booking_id;
            $booking = $bookingId ? Booking::with(['guest', 'company', 'primaryBooking.company'])->find($bookingId) : null;
            $customerName = $firstKot->customer_name ?: ($booking?->primaryBooking?->guest?->guest_name ?? $booking?->guest?->guest_name ?? 'Room Guest');
            $customerPhone = $firstKot->customer_phone ?: ($booking?->guest?->mobile ?? null);
            $roomNumber = $room->room_number;

            $reqCompanyId = $request->input('company_id')
                ? (int)$request->input('company_id')
                : ($existingGenBill?->company_id ?: ($allKots->first(fn($k) => !empty($k->company_id))?->company_id));
            [$companyObj, $companyId, $companyName, $customerGstin] = $this->resolveOrCreateSettlementCompany(
                $request,
                $reqCompanyId,
                $booking,
                $existingGenBill ?? $firstKot,
                $existingGenBill?->company_name ?: ($allKots->first(fn($k) => !empty($k->company_name))?->company_name),
                $isGenerateOnly
            );

            $consolidatedMap = [];
            $subtotal = 0;

            $sources = collect();
            if ($existingGenBill) {
                $sources->push($existingGenBill);
            }
            foreach ($activeKots as $ak) {
                $sources->push($ak);
            }

            foreach ($sources as $srcOrder) {
                foreach ($srcOrder->items as $it) {
                    $lineTotal = (float) $it->line_total;
                    $subtotal += $lineTotal;
                    $key = $it->item_name . '_' . (float) $it->unit_price;
                    if (!isset($consolidatedMap[$key])) {
                        $consolidatedMap[$key] = [
                            'pos_item_id' => $it->pos_item_id,
                            'name' => $it->item_name,
                            'price' => (float) $it->unit_price,
                            'quantity' => 0,
                            'line_total' => 0.0,
                            'instructions' => $it->instructions,
                        ];
                    }
                    $consolidatedMap[$key]['quantity'] += (int) $it->quantity;
                    $consolidatedMap[$key]['line_total'] += $lineTotal;
                }
            }

            $consolidatedItems = array_values($consolidatedMap);
            $subtotal = round($subtotal);

            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            $hasPosPrivilege = filter_var($request->input('has_privilege_card'), FILTER_VALIDATE_BOOLEAN);
            $privCardNo = $hasPosPrivilege ? (trim((string) $request->input('privilege_card_no', '')) ?: null) : null;
            $posFoodDiscVal = (float) $request->input('food_discount_value', 0);

            $kotWithPriv = $existingGenBill && ((float)$existingGenBill->discount_amount > 0 || !empty($existingGenBill->privilege_card_no))
                ? $existingGenBill
                : $allKots->first(fn($k) => !empty($k->privilege_card_no) || (float) $k->discount_amount > 0);
            if (!$privCardNo && $kotWithPriv?->privilege_card_no) {
                $privCardNo = $kotWithPriv->privilege_card_no;
            }

            if ($posFoodDiscVal > 0) {
                $foodDiscType = $request->input('food_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage';
                $foodDiscVal = $posFoodDiscVal;
                $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
            } elseif ($kotWithPriv && (float) $kotWithPriv->discount_amount > 0) {
                $foodDiscType = $kotWithPriv->discount_type ?: 'percentage';
                $foodDiscVal = ($foodDiscType === 'amount') ? (float) $kotWithPriv->discount_amount : (float) $kotWithPriv->discount_percentage;
                $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
            } elseif ($booking && $billingType !== 'Charged to Room Folio') {
                $primaryB = $booking->primaryBooking ?? $booking;
                $foodDiscType = $booking->food_discount ?? $primaryB->food_discount;
                $foodDiscVal = (float) ($booking->food_value ?? ($primaryB->food_value ?? 0));
                $comp = $booking->company ?? $primaryB->company;
                if ($foodDiscVal <= 0 && $comp) {
                    $foodDiscType = $comp->food_discount ?? 'percentage';
                    $foodDiscVal = (float) ($comp->food_value ?? 0);
                }
                if ($foodDiscVal > 0) {
                    $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
                }
            }

            $discountAmount = round($discountAmount);
            $taxableSubtotal = max(0, round($subtotal - $discountAmount));
            $taxRate = (float) AppSetting::get('default_gst_pos', 5.00);
            $taxAmount = round($taxableSubtotal * ($taxRate / 100));
            $grossTotal = round($taxableSubtotal + $taxAmount);

            $foodAdvImpact = null;
            $advanceCoveredAmount = 0.00;
            $folioChargedAmount = $grossTotal;

            if (!$isGenerateOnly && $billingType === 'Charged to Room Folio' && $booking) {
                $foodAdvImpact = FoodAdvanceService::calculateOrderImpact($booking, $taxableSubtotal);
                if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                    $taxRate = $foodAdvImpact['gst_rate'];
                    $taxAmount = $foodAdvImpact['gst_amount'];
                    $grossTotal = round($taxableSubtotal + $taxAmount, 0);
                    $advanceCoveredAmount = round($foodAdvImpact['covered_amount'], 0);
                    $folioChargedAmount = round($foodAdvImpact['charged_total'], 0);
                }
            }

            $uniDiscType = null;
            $uniDiscVal = (float) $request->input('universal_discount_value', 0);
            if ($uniDiscVal <= 0 && $existingGenBill && (float)$existingGenBill->universal_discount_amount > 0) {
                $uniDiscType = $existingGenBill->universal_discount_type ?: 'percentage';
                $uniDiscVal = (float)$existingGenBill->universal_discount_value;
            }
            $uniDiscAmount = 0.0;
            if ($uniDiscVal > 0 && $grossTotal > 0) {
                $uniDiscType = ($uniDiscType ?: ($request->input('universal_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage'));
                $uniDiscAmount = ($uniDiscType === 'amount') ? min($grossTotal, round($uniDiscVal)) : min($grossTotal, round($grossTotal * ($uniDiscVal / 100)));
            }

            $totalAmount = max(0, round($grossTotal - $uniDiscAmount));
            $folioChargedAmount = max(0, round($folioChargedAmount - $uniDiscAmount));

            $billNumber = $existingGenBill ? $existingGenBill->order_number : $this->generateUniqueBillNumber('RMF');
            $paymentStatus = $isGenerateOnly
                ? 'Pending'
                : match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Pending Settlement' => 'Pending',
                    default => 'Paid',
                };
            $orderStatus = $isGenerateOnly ? 'Bill Generated' : 'Completed';

            $roomServiceOrderId = $existingGenBill?->room_service_order_id;
            if (!$isGenerateOnly && $booking) {
                $rsOrderNumber = $billNumber;
                $rsPaymentStatus = match ($billingType) {
                    'Charged to Room Folio' => 'Charged to Room Folio',
                    'Cash Paid', 'Cash' => 'Paid via Cash',
                    'Digital UPI / Card Paid' => 'Paid via UPI/Card',
                    default => 'Paid via ' . $billingType,
                };
                $rsOrderStatus = ($billingType === 'Charged to Room Folio') ? 'Delivered' : 'Completed';
                $instructionsNote = ($billingType === 'Charged to Room Folio')
                    ? "POS Room Dining Final RMF Bill (Folio - {$allKots->count()} KOTs Combined): "
                    : "POS Room Dining Final RMF Bill ({$billingType} - Settled on Spot): ";
                $instructionsNote .= "[Room {$roomNumber}] " . ($validated['special_instructions'] ?? 'None');

                if ($discountAmount > 0) {
                    $discLabel = ($foodDiscType === 'amount') ? '₹' . number_format($foodDiscVal, 2) : $foodDiscVal . '%';
                    $instructionsNote .= " [Food Discount: {$discLabel} (-₹" . number_format($discountAmount, 2) . ")]";
                }
                if ($uniDiscAmount > 0) {
                    $uLabel = ($uniDiscType === 'amount') ? '₹' . number_format($uniDiscVal, 2) : $uniDiscVal . '%';
                    $instructionsNote .= " [Universal Discount: {$uLabel} (-₹" . number_format($uniDiscAmount, 2) . ")]";
                }
                if ($foodAdvImpact && $foodAdvImpact['has_food_advance']) {
                    if ($foodAdvImpact['excess_amount'] > 0) {
                        $instructionsNote .= " [Food Advance: ₹" . number_format($advanceCoveredAmount, 2) . " cut | Excess: ₹" . number_format($foodAdvImpact['excess_amount'], 2) . " + GST = ₹" . number_format($folioChargedAmount, 2) . " Folio Due]";
                    } else {
                        $instructionsNote .= " [Food Advance: ₹" . number_format($advanceCoveredAmount, 2) . " cut | 100% Covered]";
                    }
                }

                $rsOrder = RoomServiceOrder::create([
                    'order_number' => $rsOrderNumber,
                    'room_id' => $room->id,
                    'booking_id' => $booking->id,
                    'guest_name' => $customerName,
                    'room_number' => $roomNumber,
                    'table_number' => null,
                    'customer_gstin' => $customerGstin,
                    'privilege_card_no' => $privCardNo,
                    'subtotal' => $subtotal,
                    'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                    'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                    'discount_amount' => $discountAmount,
                    'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                    'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                    'universal_discount_amount' => $uniDiscAmount,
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

            $billAttributes = [
                'order_number' => $billNumber,
                'order_type' => 'Room Dining',
                'is_kot' => false,
                'kot_number' => null,
                'kot_sequence' => 1,
                'table_number' => null,
                'table_id' => null,
                'room_id' => $room->id,
                'booking_id' => $bookingId,
                'company_id' => $companyId,
                'company_name' => $companyName,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_gstin' => $customerGstin,
                'privilege_card_no' => $privCardNo,
                'room_number' => $roomNumber,
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                'discount_amount' => $discountAmount,
                'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                'universal_discount_amount' => $uniDiscAmount,
                'tax_percentage' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'billing_type' => $billingType,
                'payment_status' => $paymentStatus,
                'status' => $orderStatus,
                'server_name' => 'Debashis Roy (Cashier)',
                'special_instructions' => $validated['special_instructions'] ?? ("Consolidated RMF bill for {$allKots->count()} KOTs"),
                'room_service_order_id' => $roomServiceOrderId,
            ];

            if ($existingGenBill) {
                $existingGenBill->update($billAttributes);
                if ($activeKots->isNotEmpty()) {
                    $existingGenBill->items()->delete();
                    foreach ($consolidatedItems as $ci) {
                        PosOrderItem::create([
                            'pos_order_id' => $existingGenBill->id,
                            'pos_item_id' => $ci['pos_item_id'] ?? null,
                            'item_name' => $ci['name'],
                            'unit_price' => $ci['price'],
                            'quantity' => $ci['quantity'],
                            'line_total' => $ci['line_total'],
                            'instructions' => $ci['instructions'] ?? null,
                        ]);
                    }
                }
                $masterBill = $existingGenBill->fresh();
            } else {
                $masterBill = PosOrder::create($billAttributes);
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
            }

            foreach ($activeKots as $kot) {
                $kot->update([
                    'parent_order_id' => $masterBill->id,
                    'payment_status' => $isGenerateOnly ? 'Billed' : 'Settled',
                    'status' => 'Completed',
                ]);
            }
            if (!$isGenerateOnly && $existingGenBill) {
                PosOrder::where('parent_order_id', $masterBill->id)->update([
                    'payment_status' => 'Settled',
                    'status' => 'Completed',
                ]);
            }

            $masterBill->load(['items', 'room', 'booking.guest', 'booking.company', 'kotOrders']);
            $masterBill->company_gstin = $customerGstin;

            if ($isGenerateOnly) {
                $successMsg = "Room {$roomNumber} RMF Bill ({$billNumber}) of ₹" . number_format($totalAmount, 2) . " generated! Pending Settlement.";
            } else {
                $successMsg = ($billingType === 'Charged to Room Folio')
                    ? "Room {$roomNumber} RMF Bill ({$billNumber}) of ₹" . number_format($totalAmount, 2) . " settled and posted to Room Folio!"
                    : "Room {$roomNumber} RMF Bill ({$billNumber}) of ₹" . number_format($totalAmount, 2) . " settled via {$billingType}!";
            }

            $tSessions = $this->buildTableSessionsMap();
            $rSessions = $this->buildRoomSessionsMap();
            $twSessions = $this->buildTakeawaySessionsMap();

            ActivityLog::record('POS', $isGenerateOnly ? 'room_bill_generated' : 'room_bill_settled', $successMsg, $billNumber, $masterBill, [
                'kots_count' => $allKots->count(),
                'room' => $roomNumber,
                'prev_payment_status' => 'Unsettled',
            ], [
                'bill_number' => $billNumber,
                'billing_type' => $billingType,
                'total_amount' => (float)$totalAmount,
                'payment_status' => $masterBill->payment_status,
            ]);

            \App\Services\StaffLogService::record('pos', ($isGenerateOnly ? 'Generated' : 'Settled') . " Room RMF Bill {$billNumber}", [
                'reference_no' => $billNumber,
                'room_number'  => $roomNumber ?? $room->room_number,
                'guest_name'   => $customerName ?? null,
                'amount'       => $totalAmount,
                'details'      => $successMsg,
            ]);

            return response()->json([
                'success' => true,
                'is_billed_only' => $isGenerateOnly,
                'message' => $successMsg,
                'bill' => $masterBill,
                'room' => $room,
                'kots_count' => $allKots->count(),
                'roomSessions' => $rSessions,
                'tableSessions' => $tSessions,
                'takeawaySessions' => $twSessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tSessions, $rSessions, $twSessions),
                'companies' => \App\Models\Company::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'gstin', 'address', 'food_discount', 'food_value']),
            ]);
        });
    }

    /**
     * Generate a short unique URL-safe key for a Takeaway / Walk-in running session.
     */
    private function generateUniqueTakeawaySessionKey(): string
    {
        $prefix = 'TW-' . date('ymd') . '-';
        $latest = PosOrder::where('takeaway_session_key', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('takeaway_session_key');
        $seq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }
        $candidate = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        while (PosOrder::where('takeaway_session_key', $candidate)->exists()) {
            $seq++;
            $candidate = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }

    /**
     * Build active running Takeaway / Walk-in KOT sessions & Unsettled Takeaway Bills map keyed by session_key.
     */
    public function buildTakeawaySessionsMap($defaultGstPos = null): array
    {
        if ($defaultGstPos === null) {
            $defaultGstPos = (float) AppSetting::get('default_gst_pos', 5.00);
        }

        $activeKots = PosOrder::where('order_type', 'Takeaway')
            ->whereNull('table_id')
            ->where('is_kot', true)
            ->whereNull('parent_order_id')
            ->where('status', '!=', 'Cancelled')
            ->where('payment_status', 'Pending')
            ->with(['items', 'booking.guest', 'booking.company'])
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy(fn ($o) => $o->takeaway_session_key ?: ('LEGACY-' . $o->id));

        $genBills = PosOrder::where('order_type', 'Takeaway')
            ->whereNull('table_id')
            ->where('is_kot', false)
            ->where('payment_status', 'Pending')
            ->where('status', '!=', 'Cancelled')
            ->with(['items', 'booking.guest', 'booking.company', 'kotOrders.items'])
            ->latest('id')
            ->get()
            ->groupBy(fn ($o) => $o->takeaway_session_key ?: ('LEGACY-' . $o->id));

        $allKeys = $activeKots->keys()->merge($genBills->keys())->unique();
        $takeawaySessions = [];

        foreach ($allKeys as $sKey) {
            $kots = $activeKots[$sKey] ?? collect();
            $genBill = ($genBills[$sKey] ?? collect())->first();
            if ($kots->isEmpty() && $genBill === null) {
                continue;
            }

            $displayKots = $genBill
                ? $genBill->kotOrders->concat($kots)->unique('id')->values()
                : $kots;
            if ($displayKots->isEmpty() && $genBill) {
                $displayKots = collect([$genBill]);
            }
            $firstKot = $displayKots->first() ?? $genBill;

            $allItems = collect();
            $consolidatedMap = [];
            $subtotal = 0.0;

            $itemSources = collect();
            if ($genBill) {
                $itemSources->push($genBill);
            }
            foreach ($kots as $k) {
                $itemSources->push($k);
            }

            foreach ($itemSources as $src) {
                foreach ($src->items as $it) {
                    $lineTotal = (float) $it->line_total;
                    $subtotal += $lineTotal;

                    $allItems->push([
                        'id' => $it->id,
                        'pos_item_id' => $it->pos_item_id,
                        'kot_id' => $src->id,
                        'kot_number' => $src->order_number,
                        'item_name' => $it->item_name,
                        'unit_price' => (float) $it->unit_price,
                        'quantity' => (int) $it->quantity,
                        'line_total' => $lineTotal,
                        'instructions' => $it->instructions,
                    ]);

                    $key = $it->item_name . '_' . (float) $it->unit_price;
                    if (!isset($consolidatedMap[$key])) {
                        $consolidatedMap[$key] = [
                            'pos_item_id' => $it->pos_item_id,
                            'item_name' => $it->item_name,
                            'unit_price' => (float) $it->unit_price,
                            'quantity' => 0,
                            'line_total' => 0.0,
                            'instructions' => $it->instructions,
                        ];
                    }
                    $consolidatedMap[$key]['quantity'] += (int) $it->quantity;
                    $consolidatedMap[$key]['line_total'] += $lineTotal;
                }
            }

            $subtotal = round($subtotal);
            $kotPriv = $genBill && ((float) $genBill->discount_amount > 0 || !empty($genBill->privilege_card_no))
                ? $genBill
                : $displayKots->first(fn ($k) => !empty($k->privilege_card_no) || (float) $k->discount_amount > 0);

            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            if ($kotPriv && (float) $kotPriv->discount_amount > 0) {
                $foodDiscType = $kotPriv->discount_type ?: 'percentage';
                $foodDiscVal = $foodDiscType === 'amount' ? (float) $kotPriv->discount_amount : (float) $kotPriv->discount_percentage;
                $discountAmount = $foodDiscType === 'amount' ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
            }

            $taxable = max(0, round($subtotal - $discountAmount));
            $taxAmount = round($taxable * ($defaultGstPos / 100));
            $totalAmount = round($taxable + $taxAmount);

            $compId = $genBill?->company_id ?: ($displayKots->first(fn ($k) => !empty($k->company_id))?->company_id);
            $compObj = $compId ? \App\Models\Company::find($compId) : null;
            $resolvedGstin = $this->resolvePosGstin($genBill?->customer_gstin, $compObj, null, $firstKot);

            $note = trim((string) ($genBill?->takeaway_note ?: ($displayKots->first(fn ($k) => !empty($k->takeaway_note))?->takeaway_note ?? '')));
            $firstCreated = $firstKot->created_at;
            $elapsedMins = $firstCreated ? max(0, (int) $firstCreated->diffInMinutes(now())) : 0;
            $elapsedHm = sprintf('%d:%02d', intdiv($elapsedMins, 60), $elapsedMins % 60);
            $shortCode = str_contains($sKey, '-') ? last(explode('-', $sKey)) : $sKey;
            $displayLabel = $note !== '' ? "Takeaway ({$note})" : "Takeaway #{$shortCode}";

            $takeawaySessions[$sKey] = [
                'session_key' => $sKey,
                'display_label' => $displayLabel,
                'short_code' => $shortCode,
                'takeaway_note' => $note,
                'order_type' => 'Takeaway',
                'room_id' => null,
                'room_number' => null,
                'booking_id' => null,
                'company_id' => $compObj?->id ?? $compId,
                'company_name' => $compObj?->name ?? ($genBill?->company_name ?: $firstKot->company_name),
                'company_address' => $compObj?->address ?? '',
                'customer_name' => $firstKot->customer_name ?: ($note !== '' ? $note : 'Takeaway Guest'),
                'customer_phone' => $firstKot->customer_phone,
                'customer_gstin' => $resolvedGstin,
                'privilege_card_no' => $kotPriv?->privilege_card_no,
                'is_billed' => $genBill !== null,
                'generated_bill_id' => $genBill?->id,
                'generated_bill_number' => $genBill?->order_number,
                'first_kot_at' => $firstCreated?->toIso8601String(),
                'elapsed_hm' => $elapsedHm,
                'kots_count' => $displayKots->count(),
                'kots' => $displayKots->map(function ($k) {
                    return [
                        'id' => $k->id,
                        'order_number' => $k->order_number,
                        'time' => $k->created_at?->format('h:i A') ?? '',
                        'items_count' => $k->items->sum('quantity'),
                        'subtotal' => (float) $k->subtotal,
                        'special_instructions' => $k->special_instructions,
                        'items' => $k->items->map(function ($it) {
                            return [
                                'id' => $it->id,
                                'pos_item_id' => $it->pos_item_id,
                                'item_name' => $it->item_name,
                                'unit_price' => (float) $it->unit_price,
                                'quantity' => (int) $it->quantity,
                                'line_total' => (float) $it->line_total,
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

        return $takeawaySessions;
    }

    /**
     * Combine all unsettled POS sessions (Table, Room, Takeaway) into a unified list for the Unsettled Bills tab.
     */
    public function buildUnsettledBillsList(?array $tableSessions = null, ?array $roomSessions = null, ?array $takeawaySessions = null): array
    {
        $tableSessions = $tableSessions ?? $this->buildTableSessionsMap();
        $roomSessions = $roomSessions ?? $this->buildRoomSessionsMap();
        $takeawaySessions = $takeawaySessions ?? $this->buildTakeawaySessionsMap();

        $list = [];

        foreach ($tableSessions as $tid => $s) {
            $qty = collect($s['raw_items'] ?? [])->sum(fn ($it) => (int) ($it['quantity'] ?? 1));
            $list[] = [
                'mode' => 'table',
                'target_id' => (string) $tid,
                'title' => trim(($s['table_number'] ?? 'Table') . (!empty($s['table_name']) ? ' (' . $s['table_name'] . ')' : '')),
                'subtitle' => !empty($s['room_number'])
                    ? ('Room ' . $s['room_number'] . ' • ' . ($s['customer_name'] ?? 'Guest'))
                    : ($s['customer_name'] ?? 'Walk-in Guest'),
                'is_billed' => (bool) ($s['is_billed'] ?? false),
                'bill_number' => $s['generated_bill_number'] ?? null,
                'kots_count' => (int) ($s['kots_count'] ?? 0),
                'items_count' => $qty,
                'total_amount' => (float) ($s['total_amount'] ?? 0),
                'elapsed_hm' => $s['elapsed_hm'] ?? '0:00',
                'first_kot_at' => $s['first_kot_at'] ?? null,
            ];
        }

        foreach ($roomSessions as $rid => $s) {
            $qty = collect($s['raw_items'] ?? [])->sum(fn ($it) => (int) ($it['quantity'] ?? 1));
            $list[] = [
                'mode' => 'room',
                'target_id' => (string) $rid,
                'title' => 'Room ' . ($s['room_number'] ?? $rid),
                'subtitle' => $s['customer_name'] ?? 'In-House Guest',
                'is_billed' => (bool) ($s['is_billed'] ?? false),
                'bill_number' => $s['generated_bill_number'] ?? null,
                'kots_count' => (int) ($s['kots_count'] ?? 0),
                'items_count' => $qty,
                'total_amount' => (float) ($s['total_amount'] ?? 0),
                'elapsed_hm' => $s['elapsed_hm'] ?? '',
                'first_kot_at' => $s['first_kot_at'] ?? null,
            ];
        }

        foreach ($takeawaySessions as $sKey => $s) {
            $qty = collect($s['raw_items'] ?? [])->sum(fn ($it) => (int) ($it['quantity'] ?? 1));
            $list[] = [
                'mode' => 'takeaway',
                'target_id' => (string) $sKey,
                'title' => $s['display_label'] ?? ('Takeaway #' . $sKey),
                'subtitle' => !empty($s['takeaway_note'])
                    ? ('Note: ' . $s['takeaway_note'])
                    : ($s['customer_name'] ?? 'Takeaway Guest'),
                'is_billed' => (bool) ($s['is_billed'] ?? false),
                'bill_number' => $s['generated_bill_number'] ?? null,
                'kots_count' => (int) ($s['kots_count'] ?? 0),
                'items_count' => $qty,
                'total_amount' => (float) ($s['total_amount'] ?? 0),
                'elapsed_hm' => $s['elapsed_hm'] ?? '0:00',
                'first_kot_at' => $s['first_kot_at'] ?? null,
            ];
        }

        usort($list, function ($a, $b) {
            if ($a['is_billed'] !== $b['is_billed']) {
                return $a['is_billed'] ? -1 : 1;
            }
            return strcmp((string) ($b['first_kot_at'] ?? ''), (string) ($a['first_kot_at'] ?? ''));
        });

        return $list;
    }

    /**
     * Get active Takeaway / Walk-in KOT session details.
     */
    public function getTakeawaySession(string $sessionKey)
    {
        $sessions = $this->buildTakeawaySessionsMap();
        $sess = $sessions[$sessionKey] ?? null;

        return response()->json([
            'success' => true,
            'has_active_session' => $sess !== null,
            'session_key' => $sessionKey,
            'session' => $sess,
        ]);
    }

    /**
     * Generate OR Settle a single consolidated RF Bill for all running KOTs in a Takeaway session.
     */
    public function settleTakeawayBill(Request $request, string $sessionKey)
    {
        $validated = $request->validate([
            'action' => 'nullable|in:generate_bill,settle',
            'billing_type' => ['nullable', Rule::in($this->allowedBillingTypes())],
            'company_id' => 'nullable|integer|exists:companies,id',
            'company_name' => 'nullable|string|max:191',
            'company_address' => 'nullable|string|max:500',
            'customer_gstin' => 'nullable|string|max:30',
            'special_instructions' => 'nullable|string|max:500',
            'takeaway_note' => 'nullable|string|max:255',
        ]);

        $action = $validated['action'] ?? 'settle';
        $isGenerateOnly = ($action === 'generate_bill');
        $billingType = $validated['billing_type'] ?? ($isGenerateOnly ? 'Pending Settlement' : 'Cash Paid');
        if (!$isGenerateOnly && ($billingType === 'Pending Settlement' || $billingType === 'Charged to Room Folio')) {
            $billingType = 'Cash Paid';
        }

        return DB::transaction(function () use ($validated, $billingType, $isGenerateOnly, $sessionKey, $request) {
            $isLegacy = str_starts_with($sessionKey, 'LEGACY-');
            $legacyId = $isLegacy ? (int) substr($sessionKey, 7) : null;

            $existingGenBillQuery = PosOrder::where('order_type', 'Takeaway')
                ->whereNull('table_id')
                ->where('is_kot', false)
                ->where('payment_status', 'Pending')
                ->where('status', '!=', 'Cancelled');

            if ($isLegacy && $legacyId) {
                $existingGenBillQuery->where('id', $legacyId);
            } else {
                $existingGenBillQuery->where('takeaway_session_key', $sessionKey);
            }

            $existingGenBill = $existingGenBillQuery
                ->with(['items', 'kotOrders.items'])
                ->latest('id')
                ->first();

            $activeKotsQuery = PosOrder::where('order_type', 'Takeaway')
                ->whereNull('table_id')
                ->where('is_kot', true)
                ->whereNull('parent_order_id')
                ->where('status', '!=', 'Cancelled')
                ->where('payment_status', 'Pending');

            if ($isLegacy && $legacyId) {
                $activeKotsQuery->where('id', $legacyId);
            } else {
                $activeKotsQuery->where('takeaway_session_key', $sessionKey);
            }

            $activeKots = $activeKotsQuery->with(['items'])->orderBy('id', 'asc')->get();

            if ($activeKots->isEmpty() && !$existingGenBill) {
                return response()->json([
                    'success' => false,
                    'message' => "No active Takeaway KOTs or pending bill found for session {$sessionKey}.",
                ], 422);
            }

            $allKots = $existingGenBill
                ? $existingGenBill->kotOrders->concat($activeKots)->unique('id')->values()
                : $activeKots;
            $firstKot = $allKots->first() ?? $existingGenBill;

            $note = trim((string) ($validated['takeaway_note'] ?? ($existingGenBill?->takeaway_note ?: ($firstKot->takeaway_note ?? '')))) ?: null;
            $customerName = $note ?: ($firstKot->customer_name ?: 'Takeaway Guest');
            $customerPhone = $firstKot->customer_phone;

            $consolidatedMap = [];
            $subtotal = 0.0;
            $sources = collect();
            if ($existingGenBill) {
                $sources->push($existingGenBill);
            }
            foreach ($activeKots as $ak) {
                $sources->push($ak);
            }

            foreach ($sources as $srcOrder) {
                foreach ($srcOrder->items as $it) {
                    $lineTotal = (float) $it->line_total;
                    $subtotal += $lineTotal;

                    $key = $it->item_name . '_' . (float) $it->unit_price;
                    if (!isset($consolidatedMap[$key])) {
                        $consolidatedMap[$key] = [
                            'pos_item_id' => $it->pos_item_id,
                            'name' => $it->item_name,
                            'price' => (float) $it->unit_price,
                            'quantity' => 0,
                            'line_total' => 0.0,
                            'instructions' => $it->instructions,
                        ];
                    }
                    $consolidatedMap[$key]['quantity'] += (int) $it->quantity;
                    $consolidatedMap[$key]['line_total'] += $lineTotal;
                }
            }

            $consolidatedItems = array_values($consolidatedMap);

            $reqCompanyId = $request->has('company_id')
                ? ($request->filled('company_id') ? (int) $request->input('company_id') : null)
                : ($existingGenBill?->company_id ?: ($allKots->first(fn ($k) => !empty($k->company_id))?->company_id));

            [$companyObj, $companyId, $companyName, $customerGstin] = $this->resolveOrCreateSettlementCompany(
                $request,
                $reqCompanyId,
                null,
                $existingGenBill ?? $firstKot,
                $existingGenBill?->company_name ?: ($allKots->first(fn ($k) => !empty($k->company_name))?->company_name),
                $isGenerateOnly
            );

            $subtotal = round($subtotal);
            $foodDiscType = null;
            $foodDiscVal = 0.0;
            $discountAmount = 0.0;
            $hasPosPrivilege = filter_var($request->input('has_privilege_card'), FILTER_VALIDATE_BOOLEAN);
            $privCardNo = $hasPosPrivilege ? (trim((string) $request->input('privilege_card_no', '')) ?: null) : null;
            $posFoodDiscVal = (float) $request->input('food_discount_value', 0);

            $kotWithPriv = $existingGenBill && ((float) $existingGenBill->discount_amount > 0 || !empty($existingGenBill->privilege_card_no))
                ? $existingGenBill
                : $allKots->first(fn ($k) => !empty($k->privilege_card_no) || (float) $k->discount_amount > 0);
            if (!$privCardNo && $kotWithPriv?->privilege_card_no) {
                $privCardNo = $kotWithPriv->privilege_card_no;
            }

            if ($posFoodDiscVal > 0) {
                $foodDiscType = $request->input('food_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage';
                $foodDiscVal = $posFoodDiscVal;
                $discountAmount = ($foodDiscType === 'amount') ? min($subtotal, round($foodDiscVal)) : round($subtotal * ($foodDiscVal / 100));
            } elseif ($kotWithPriv && (float) $kotWithPriv->discount_amount > 0) {
                $foodDiscType = $kotWithPriv->discount_type ?: 'percentage';
                if ($foodDiscType === 'amount') {
                    $foodDiscVal = (float) $kotWithPriv->discount_amount;
                    $discountAmount = min($subtotal, round($foodDiscVal));
                } else {
                    $foodDiscVal = (float) $kotWithPriv->discount_percentage;
                    $discountAmount = round($subtotal * ($foodDiscVal / 100));
                }
            }

            $discountAmount = round($discountAmount);
            $taxableSubtotal = max(0, round($subtotal - $discountAmount));
            $taxRate = (float) AppSetting::get('default_gst_pos', 5.00);
            $taxAmount = round($taxableSubtotal * ($taxRate / 100));
            $grossTotal = round($taxableSubtotal + $taxAmount);

            $uniDiscType = null;
            $uniDiscVal = (float) $request->input('universal_discount_value', 0);
            if ($uniDiscVal <= 0 && $existingGenBill && (float) $existingGenBill->universal_discount_amount > 0) {
                $uniDiscType = $existingGenBill->universal_discount_type ?: 'percentage';
                $uniDiscVal = (float) $existingGenBill->universal_discount_value;
            }
            $uniDiscAmount = 0.0;
            if ($uniDiscVal > 0 && $grossTotal > 0) {
                $uniDiscType = ($uniDiscType ?: ($request->input('universal_discount_type', 'percentage') === 'amount' ? 'amount' : 'percentage'));
                $uniDiscAmount = ($uniDiscType === 'amount') ? min($grossTotal, round($uniDiscVal)) : min($grossTotal, round($grossTotal * ($uniDiscVal / 100)));
            }

            $totalAmount = max(0, round($grossTotal - $uniDiscAmount));
            $billNumber = $existingGenBill ? $existingGenBill->order_number : $this->generateUniqueBillNumber('RF');
            $paymentStatus = $isGenerateOnly ? 'Pending' : 'Paid';
            $orderStatus = $isGenerateOnly ? 'Bill Generated' : 'Completed';

            $billAttributes = [
                'order_number' => $billNumber,
                'order_type' => 'Takeaway',
                'is_kot' => false,
                'kot_number' => null,
                'kot_sequence' => 1,
                'table_number' => $note ? ('Takeaway: ' . $note) : 'Takeaway',
                'table_id' => null,
                'takeaway_session_key' => $isLegacy ? $existingGenBill?->takeaway_session_key : $sessionKey,
                'takeaway_note' => $note,
                'room_id' => null,
                'booking_id' => null,
                'company_id' => $companyId,
                'company_name' => $companyName,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_gstin' => $customerGstin,
                'privilege_card_no' => $privCardNo,
                'room_number' => null,
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? $foodDiscType : null,
                'discount_percentage' => ($foodDiscType === 'percentage' && $discountAmount > 0) ? $foodDiscVal : 0.00,
                'discount_amount' => $discountAmount,
                'universal_discount_type' => $uniDiscAmount > 0 ? $uniDiscType : null,
                'universal_discount_value' => $uniDiscAmount > 0 ? $uniDiscVal : 0.00,
                'universal_discount_amount' => $uniDiscAmount,
                'tax_percentage' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'billing_type' => $billingType,
                'payment_status' => $paymentStatus,
                'status' => $orderStatus,
                'server_name' => 'Debashis Roy (Cashier)',
                'special_instructions' => $validated['special_instructions'] ?? ($note ?: ("Consolidated Takeaway bill for {$allKots->count()} KOTs")),
                'room_service_order_id' => null,
            ];

            if ($existingGenBill) {
                $existingGenBill->update($billAttributes);
                if ($activeKots->isNotEmpty()) {
                    $existingGenBill->items()->delete();
                    foreach ($consolidatedItems as $ci) {
                        PosOrderItem::create([
                            'pos_order_id' => $existingGenBill->id,
                            'pos_item_id' => $ci['pos_item_id'] ?? null,
                            'item_name' => $ci['name'],
                            'unit_price' => $ci['price'],
                            'quantity' => $ci['quantity'],
                            'line_total' => $ci['line_total'],
                            'instructions' => $ci['instructions'] ?? null,
                        ]);
                    }
                }
                $masterBill = $existingGenBill->fresh();
            } else {
                $masterBill = PosOrder::create($billAttributes);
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
            }

            foreach ($activeKots as $kot) {
                $kot->update([
                    'parent_order_id' => $masterBill->id,
                    'payment_status' => $isGenerateOnly ? 'Billed' : 'Settled',
                    'status' => 'Completed',
                ]);
            }
            if (!$isGenerateOnly && $existingGenBill) {
                PosOrder::where('parent_order_id', $masterBill->id)->update([
                    'payment_status' => 'Settled',
                    'status' => 'Completed',
                ]);
            }

            $masterBill->load(['items', 'kotOrders']);
            $masterBill->company_gstin = $customerGstin;

            $tSessions = $this->buildTableSessionsMap();
            $rSessions = $this->buildRoomSessionsMap();
            $twSessions = $this->buildTakeawaySessionsMap();

            $successMsg = $isGenerateOnly
                ? "Takeaway Bill {$billNumber} (₹" . number_format($totalAmount, 2) . ") generated! Pending Settlement."
                : "Takeaway Bill {$billNumber} (₹" . number_format($totalAmount, 2) . ") settled via {$billingType}!";

            ActivityLog::record('POS', $isGenerateOnly ? 'takeaway_bill_generated' : 'takeaway_bill_settled', $successMsg, $billNumber, $masterBill, [
                'kots_count' => $allKots->count(),
                'session_key' => $sessionKey,
            ], [
                'bill_number' => $billNumber,
                'billing_type' => $billingType,
                'total_amount' => (float)$totalAmount,
                'payment_status' => $masterBill->payment_status,
            ]);

            \App\Services\StaffLogService::record('pos', ($isGenerateOnly ? 'Generated' : 'Settled') . " Takeaway Bill {$billNumber}", [
                'reference_no' => $billNumber,
                'guest_name'   => $customerName ?? null,
                'amount'       => $totalAmount,
                'details'      => $successMsg,
            ]);

            return response()->json([
                'success' => true,
                'is_billed_only' => $isGenerateOnly,
                'message' => $successMsg,
                'bill' => $masterBill,
                'session_key' => $sessionKey,
                'kots_count' => $allKots->count(),
                'tableSessions' => $tSessions,
                'roomSessions' => $rSessions,
                'takeawaySessions' => $twSessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tSessions, $rSessions, $twSessions),
                'companies' => \App\Models\Company::where('status', 'Active')->orderBy('name')->get(['id', 'name', 'gstin', 'address', 'food_discount', 'food_value']),
            ]);
        });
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
            $roomSessions = $this->buildRoomSessionsMap();
            $takeawaySessions = $this->buildTakeawaySessionsMap();

            ActivityLog::record('POS', 'table_shifted', "Table shifted from {$table->table_number} to {$targetTable->table_number}.", $targetTable->table_number, $targetTable, [
                'table_number' => $table->table_number,
                'table_name' => $table->table_name,
            ], [
                'table_number' => $targetTable->table_number,
                'table_name' => $targetTable->table_name,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Table shifted successfully from Table {$table->table_number} ({$table->table_name}) to Table {$targetTable->table_number} ({$targetTable->table_name})!",
                'tableSessions' => $tableSessions,
                'roomSessions' => $roomSessions,
                'takeawaySessions' => $takeawaySessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tableSessions, $roomSessions, $takeawaySessions),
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
                    KitchenStockService::restoreStockForOrderItem(
                        $posDish,
                        $qtyCancelled,
                        $order->order_number,
                        'POS Cashier'
                    );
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
                // Recalculate totals (Round Figure)
                $newSubtotal = round((float) $remainingItems->sum('line_total'));
                $taxRate = (float) ($order->tax_percentage ?: AppSetting::get('default_gst_pos', 5.00));
                $newTax = round($newSubtotal * ($taxRate / 100));
                $newTotal = round($newSubtotal + $newTax);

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
            $roomSessions = $this->buildRoomSessionsMap();
            $takeawaySessions = $this->buildTakeawaySessionsMap();

            ActivityLog::record('POS', 'kot_item_cancelled', "Item '{$itemName}' cancelled from KOT #{$order->order_number}.", $order->order_number, $order, [
                'cancelled_item' => $itemName,
                'order_status' => 'Active',
            ], [
                'order_cancelled' => $remainingItems->isEmpty(),
                'total_amount' => (float)$order->fresh()?->total_amount,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Item '{$itemName}' cancelled from KOT #{$order->order_number}." . ($remainingItems->isEmpty() ? ' (KOT cancelled as no items remain)' : ''),
                'tableSessions' => $tableSessions,
                'roomSessions' => $roomSessions,
                'takeawaySessions' => $takeawaySessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tableSessions, $roomSessions, $takeawaySessions),
                'allTables' => $allTables,
                'availableTables' => $availableTables,
                'order_cancelled' => $remainingItems->isEmpty(),
                'table_released' => $tableReleased,
            ]);
        });
    }

    /**
     * Delete/Cancel an entire active KOT ticket with required remarks and restore kitchen stock.
     */
    public function deleteKot(Request $request, PosOrder $order)
    {
        if (!$order->is_kot || $order->payment_status === 'Settled' || $order->status === 'Cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Only active running KOT tickets can be deleted.',
            ], 422);
        }

        $validated = $request->validate([
            'remarks' => 'required|string|min:2|max:500',
        ], [
            'remarks.required' => 'Please enter a remark explaining why this KOT is being deleted.',
            'remarks.min' => 'Please enter at least 2 characters for the delete remark.',
        ]);

        $remarks = trim($validated['remarks']);
        $staffName = auth()->user()?->name ?? 'POS Cashier';

        return DB::transaction(function () use ($order, $remarks, $staffName) {
            $order->load(['items', 'roomServiceOrder']);

            foreach ($order->items as $item) {
                if ($item->pos_item_id) {
                    $posDish = PosItem::lockForUpdate()->find($item->pos_item_id);
                    if ($posDish) {
                        KitchenStockService::restoreStockForOrderItem(
                            $posDish,
                            (int) $item->quantity,
                            $order->order_number,
                            $staffName
                        );
                    }
                }
            }

            if ($order->room_service_order_id && $order->roomServiceOrder) {
                $rso = $order->roomServiceOrder;
                $rsoNote = trim((string) $rso->special_instructions);
                $rso->update([
                    'order_status' => 'Cancelled',
                    'special_instructions' => trim(($rsoNote !== '' ? $rsoNote . ' | ' : '') . "[Deleted KOT Reason: {$remarks} | By: {$staffName}]"),
                ]);
            }

            // Preserve items, subtotal, tax_amount & total_amount for Cancelled audit history
            $existingNote = trim((string) $order->special_instructions);
            $deleteAuditNote = trim(($existingNote !== '' ? $existingNote . ' | ' : '') . "[Deleted KOT Reason: {$remarks} | By: {$staffName}]");

            $order->update([
                'status' => 'Cancelled',
                'payment_status' => 'Cancelled',
                'special_instructions' => $deleteAuditNote,
            ]);

            if ($order->parent_order_id) {
                $parentBill = PosOrder::with(['kotOrders.items'])->find($order->parent_order_id);
                if ($parentBill && $parentBill->status === 'Bill Generated' && $parentBill->payment_status === 'Pending') {
                    $remainingChildren = $parentBill->kotOrders->filter(fn ($k) => $k->id !== $order->id && $k->status !== 'Cancelled');
                    if ($remainingChildren->isEmpty()) {
                        $parentBill->update([
                            'status' => 'Cancelled',
                            'payment_status' => 'Cancelled',
                            'special_instructions' => trim((($parentBill->special_instructions ? $parentBill->special_instructions . ' | ' : '') . "[Deleted KOT Reason: {$remarks}]")),
                        ]);
                    }
                }
            }

            $tableReleased = false;
            if ($order->table_id) {
                $hasRemainingKots = PosOrder::where('table_id', $order->table_id)
                    ->where('id', '!=', $order->id)
                    ->where('is_kot', true)
                    ->where('status', '!=', 'Cancelled')
                    ->whereIn('payment_status', ['Pending', 'Billed'])
                    ->exists();
                $hasRemainingGenBill = PosOrder::where('table_id', $order->table_id)
                    ->where('is_kot', false)
                    ->where('status', 'Bill Generated')
                    ->where('payment_status', 'Pending')
                    ->exists();

                if (!$hasRemainingKots && !$hasRemainingGenBill) {
                    TableManage::where('id', $order->table_id)->update(['status' => 'available']);
                    $tableReleased = true;
                }
            }

            $allTables = TableManage::with(['activeKots' => function ($q) {
                $q->with(['items', 'room', 'booking.guest'])->orderBy('id', 'asc');
            }])->orderBy('id', 'asc')->get();

            $availableTables = $allTables->where('status', 'available')->values();
            $tableSessions = $this->buildTableSessionsMap($allTables);
            $roomSessions = $this->buildRoomSessionsMap();
            $takeawaySessions = $this->buildTakeawaySessionsMap();

            ActivityLog::record('POS', 'kot_deleted', "KOT #{$order->order_number} deleted. Remark: {$remarks}", $order->order_number, $order, [
                'order_number' => $order->order_number,
                'total_amount' => (float)$order->total_amount,
                'items' => $order->items->map(fn($i) => $i->item_name . ' x' . $i->quantity)->values()->all(),
            ], [
                'status' => 'Cancelled',
                'remarks' => $remarks,
            ]);

            return response()->json([
                'success' => true,
                'message' => "KOT #{$order->order_number} deleted. Stock restored.",
                'tableSessions' => $tableSessions,
                'roomSessions' => $roomSessions,
                'takeawaySessions' => $takeawaySessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tableSessions, $roomSessions, $takeawaySessions),
                'allTables' => $allTables,
                'availableTables' => $availableTables,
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
            $oldSnapshot = [
                'subtotal' => (float)$order->subtotal,
                'tax_amount' => (float)$order->tax_amount,
                'total_amount' => (float)$order->total_amount,
                'items' => $existingItems->map(fn($i) => $i->item_name . ' x' . $i->quantity . ' (₹' . $i->price . ')')->values()->all(),
            ];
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
            $roomSessions = $this->buildRoomSessionsMap();
            $takeawaySessions = $this->buildTakeawaySessionsMap();

            $order->load(['items', 'room', 'booking.guest', 'tableManage']);

            ActivityLog::record('POS', 'kot_items_updated', "KOT #{$order->order_number} items updated.", $order->order_number, $order, $oldSnapshot, [
                'subtotal' => (float)$order->subtotal,
                'tax_amount' => (float)$order->tax_amount,
                'total_amount' => (float)$order->total_amount,
                'items' => $order->items->map(fn($i) => $i->item_name . ' x' . $i->quantity . ' (₹' . $i->price . ')')->values()->all(),
            ]);

            \App\Services\StaffLogService::record('pos', "Updated KOT #{$order->order_number}", [
                'reference_no' => $order->order_number,
                'room_number'  => $order->room?->room_number ?? ($order->tableManage?->table_number ?? null),
                'guest_name'   => $order->booking?->guest?->guest_name ?? $order->customer_name,
                'amount'       => $order->total_amount,
                'details'      => "Updated KOT #{$order->order_number} items",
            ]);

            return response()->json([
                'success' => true,
                'message' => "KOT #{$order->order_number} items successfully updated!",
                'order' => $order,
                'tableSessions' => $tableSessions,
                'roomSessions' => $roomSessions,
                'takeawaySessions' => $takeawaySessions,
                'unsettledBills' => $this->buildUnsettledBillsList($tableSessions, $roomSessions, $takeawaySessions),
                'allTables' => $allTables,
                'availableTables' => $availableTables,
            ]);
        });
    }

    /**
     * Generate sequential KOT number: KOT-01, KOT-02, ...
     */
    private function generateUniqueKotNumber(): string
    {
        $existing = PosOrder::where(function ($q) {
                $q->where('order_number', 'like', 'KOT-%')
                  ->orWhere('kot_number', 'like', 'KOT-%');
            })
            ->get(['order_number', 'kot_number']);

        $maxSeq = 0;
        foreach ($existing as $row) {
            foreach ([$row->order_number, $row->kot_number] as $val) {
                if ($val && preg_match('/^KOT-(\d+)$/i', trim($val), $m)) {
                    $numVal = (int)$m[1];
                    if ($numVal > $maxSeq) {
                        $maxSeq = $numVal;
                    }
                }
            }
        }

        $nextSeq = $maxSeq + 1;
        do {
            $num = 'KOT-' . str_pad($nextSeq, 2, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (PosOrder::where('order_number', $num)->orWhere('kot_number', $num)->exists());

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

        $query = PosOrder::with(['items', 'room', 'booking.guest.title', 'tableManage', 'kotOrders'])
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
        $kpiRfCount = 0;
        $kpiRfNetTotal = 0.0;
        $kpiRfBillTotal = 0.0;
        $kpiRmfCount = 0;
        $kpiRmfNetTotal = 0.0;
        $kpiRmfBillTotal = 0.0;
        $takeawayCount = 0;
        $takeawayNetTotal = 0.0;
        $takeawayBillTotal = 0.0;

        foreach ($orders as $o) {
            $isRoomService = ($o->order_type === 'Room Dining') || str_ends_with(strtoupper((string)$o->order_number), '/RMF');
            $netAmount = max(0, round((float)$o->subtotal - (float)$o->discount_amount));
            $billAmount = round((float)$o->total_amount);

            if ($isRoomService) {
                $kpiRmfCount++;
                $kpiRmfNetTotal += $netAmount;
                $kpiRmfBillTotal += $billAmount;
            } else {
                $kpiRfCount++;
                $kpiRfNetTotal += $netAmount;
                $kpiRfBillTotal += $billAmount;
            }
            if ($o->order_type === 'Takeaway') {
                $takeawayCount++;
                $takeawayNetTotal += $netAmount;
                $takeawayBillTotal += $billAmount;
            }

            if ($outlet === 'RF' && $isRoomService) {
                continue;
            }
            if ($outlet === 'RMF' && !$isRoomService) {
                continue;
            }
            if ($outlet === 'TAKEAWAY' && $o->order_type !== 'Takeaway') {
                continue;
            }
            $isTransferred = in_array($o->payment_status, ['Transferred to Room', 'Transferred to RF']);
            $hasRoomGuest = !empty($o->room_id) || !empty($o->booking_id) || !empty($o->room_number);
            $canTransferToRoom = !$isRoomService
                && $billAmount > 0
                && !$isTransferred
                && $hasRoomGuest
                && $o->billing_type !== 'Charged to Room Folio';
            $canTransferToRf = $isRoomService
                && $billAmount > 0
                && !$isTransferred;

            $tableOrRoom = $isRoomService
                ? ($o->room_number ?: ($o->room?->room_number ?? '-'))
                : ($o->tableManage?->table_number ?: ($o->table_number ?: 'Takeaway'));

            $kotsCsv = $o->kotOrders && $o->kotOrders->isNotEmpty()
                ? $o->kotOrders->map(fn ($k) => $k->kot_number ?: $k->order_number)->filter()->implode(', ')
                : ($o->kot_number ?: '-');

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
                'kots_csv' => $kotsCsv,
                'discount_amount' => round((float) ($o->discount_amount ?? 0), 2),
                'universal_discount_amount' => round((float) ($o->universal_discount_amount ?? 0), 2),
                'tax_amount' => round((float) ($o->tax_amount ?? 0), 2),
                'net_amount' => $netAmount,
                'bill_amount' => $billAmount,
                'is_zero' => ($billAmount <= 0),
                'is_transferred' => $isTransferred,
                'can_transfer_to_room' => $canTransferToRoom,
                'can_transfer_to_rf' => $canTransferToRf,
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
        $kpiGrandBillTotal = round($kpiRfBillTotal + $kpiRmfBillTotal, 2);

        if ($request->query('export') === 'excel') {
            $summaryRows = [
                ['Restaurant (/RF) Bills', $restaurantBills->count(), (float) $restaurantBillTotal],
                ['Room Service (/RMF) Bills', $roomServiceBills->count(), (float) $roomBillTotal],
                ['Total Net Amount (Before GST)', $restaurantBills->count() + $roomServiceBills->count(), (float) $grandNetTotal],
                ['Grand Bill Amount (RF + RMF)', $restaurantBills->count() + $roomServiceBills->count(), (float) $grandBillTotal],
            ];

            $mapBillRow = fn ($r) => [
                $r->bill_no,
                $r->bill_date . ' ' . $r->bill_time,
                $r->table_or_room,
                $r->guest_name,
                $r->is_transferred ? $r->payment_status : $r->billing_type,
                $r->kots_csv,
                (float) $r->net_amount,
                (float) $r->discount_amount,
                (float) $r->universal_discount_amount,
                (float) $r->tax_amount,
                (float) $r->bill_amount,
                $r->remarks ?: '-',
            ];

            $periodLabel = ($fromDate && $toDate) ? ($fromDate . ' to ' . $toDate) : 'All Time';
            $subtitle = 'Period: ' . $periodLabel . ' | Outlet: ' . strtoupper($outlet) . ($search !== '' ? ' | Search: ' . $search : '');

            return \App\Support\ExcelExportHelper::downloadXls(
                'food_settlement_' . date('Ymd_His') . '.xlsx',
                'HOTEL SAGAR SONNET - FOOD SETTLEMENT (RF & RMF BILLS)',
                $subtitle,
                [
                    [
                        'heading' => '1. Food Settlement Summary',
                        'headers' => ['Category', 'Bills Count', 'Amount (INR)'],
                        'rows' => $summaryRows,
                    ],
                    [
                        'heading' => '2. Restaurant (/RF) Bills',
                        'headers' => ['Bill No', 'Date & Time', 'Table', 'Guest', 'Payment Mode', 'KOTs', 'Net Amount', 'Discount', 'Universal Discount', 'GST', 'Bill Amount', 'Remarks'],
                        'rows' => $restaurantBills->map($mapBillRow)->values()->all(),
                    ],
                    [
                        'heading' => '3. Room Service (/RMF) Bills',
                        'headers' => ['Bill No', 'Date & Time', 'Room', 'Guest', 'Payment Mode', 'KOTs', 'Net Amount', 'Discount', 'Universal Discount', 'GST', 'Bill Amount', 'Remarks'],
                        'rows' => $roomServiceBills->map($mapBillRow)->values()->all(),
                    ],
                ]
            );
        }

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

        $tables = TableManage::orderBy('id')->get();

        return view('pos.food-settlement', compact(
            'restaurantBills',
            'roomServiceBills',
            'restaurantNetTotal',
            'restaurantBillTotal',
            'roomNetTotal',
            'roomBillTotal',
            'grandNetTotal',
            'grandBillTotal',
            'kpiRfCount',
            'kpiRfNetTotal',
            'kpiRfBillTotal',
            'kpiRmfCount',
            'kpiRmfNetTotal',
            'kpiRmfBillTotal',
            'kpiGrandBillTotal',
            'takeawayCount',
            'takeawayNetTotal',
            'takeawayBillTotal',
            'activeRooms',
            'tables',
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
            $rsOrderNo = $rmfNumber;

            $rsOrder = RoomServiceOrder::create([
                'order_number' => $rsOrderNo,
                'booking_id' => $primaryBooking->id,
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'table_number' => $order->table_number,
                'guest_name' => $guestName,
                'customer_gstin' => $order->customer_gstin,
                'privilege_card_no' => $order->privilege_card_no,
                'subtotal' => $order->subtotal,
                'discount_type' => $order->discount_type,
                'discount_percentage' => (float)($order->discount_percentage ?? 0),
                'discount_amount' => (float)($order->discount_amount ?? 0),
                'tax_amount' => (float)($order->tax_amount ?? 0),
                'total_amount' => $order->total_amount,
                'payment_status' => 'Included in Room Tariff',
                'order_status' => 'Delivered',
                'special_instructions' => $rmfRemark,
                'served_by' => $order->server_name ?: 'POS Cashier',
            ]);

            // Add transferred food amount directly into Room Tariff / Rent (sum with existing room rent)
            $transferAmt = round((float)$order->total_amount);
            $nights = max(1, (int)($primaryBooking->total_nights ?: 1));
            $primaryBooking->room_rate = round((float)$primaryBooking->room_rate + ($transferAmt / $nights), 2);
            $primaryBooking->total_amount = round((float)$primaryBooking->total_amount + $transferAmt);
            $primaryBooking->payable_amount = round((float)$primaryBooking->payable_amount + $transferAmt);
            $primaryBooking->balance = max(0, round((float)$primaryBooking->balance + $transferAmt));
            $primaryBooking->save();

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
                'kot_number' => $order->kot_number,
                'kot_sequence' => 1,
                'table_number' => $order->table_number,
                'table_id' => $order->table_id,
                'room_id' => $room->id,
                'booking_id' => $primaryBooking->id,
                'company_id' => $order->company_id,
                'company_name' => $order->company_name,
                'customer_name' => $guestName,
                'customer_phone' => $primaryGuest?->mobile ?? $order->customer_phone,
                'customer_gstin' => $order->customer_gstin,
                'privilege_card_no' => $order->privilege_card_no,
                'room_number' => $room->room_number,
                'subtotal' => $order->subtotal,
                'discount_type' => $order->discount_type,
                'discount_percentage' => (float)($order->discount_percentage ?? 0),
                'discount_amount' => (float)($order->discount_amount ?? 0),
                'tax_percentage' => (float)($order->tax_percentage ?? 5),
                'tax_amount' => (float)($order->tax_amount ?? 0),
                'total_amount' => $order->total_amount,
                'billing_type' => 'Charged to Room Folio',
                'payment_status' => 'Charged to Room Folio',
                'status' => 'Delivered',
                'server_name' => $order->server_name ?: 'POS Cashier',
                'special_instructions' => $rmfRemark,
                'room_service_order_id' => $rsOrder->id,
            ]);

            // Re-link child KOTs to the new /RMF bill so Bill Print retains its KOTs
            PosOrder::where('parent_order_id', $order->id)->update(['parent_order_id' => $rmfOrder->id]);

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
            $oldRfVals = [
                'order_number' => $order->order_number,
                'total_amount' => (float)$transferAmt,
                'payment_status' => $order->getOriginal('payment_status'),
            ];
            $order->update([
                'subtotal' => 0.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 0.00,
                'payment_status' => 'Transferred to Room',
                'special_instructions' => $rfRemark,
            ]);

            ActivityLog::record('POS', 'transfer_to_room', "RF Bill {$order->order_number} transferred to Room #{$room->room_number} ({$rmfNumber}).", $rmfNumber, $order, $oldRfVals, [
                'rmf_bill_no' => $rmfNumber,
                'room_number' => $room->room_number,
                'transferred_amount' => (float)$transferAmt,
                'payment_status' => 'Transferred to Room',
            ]);

            return response()->json([
                'success' => true,
                'message' => "Bill {$order->order_number} transferred to Room #{$room->room_number} ({$rmfNumber}) and ₹" . number_format($transferAmt, 0) . " added to Room Tariff.",
                'rmf_bill_no' => $rmfNumber,
            ]);
        });
    }

    /**
     * Transfer a Room Service (/RMF) bill to Restaurant (/RF) (creates separate /RF bill & zeroes /RMF bill)
     */
    public function transferFoodBillToRf(Request $request, PosOrder $order)
    {
        $validated = $request->validate([
            'billing_type' => 'required|in:Cash Paid,Digital UPI / Card Paid',
            'table_id' => 'nullable|exists:table_manages,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        if ($order->is_kot) {
            return response()->json(['success' => false, 'message' => 'Only settled bills can be transferred.'], 422);
        }

        if ((float)$order->total_amount <= 0 || in_array($order->payment_status, ['Transferred to Room', 'Transferred to RF'])) {
            return response()->json(['success' => false, 'message' => 'This bill has already been cancelled or transferred.'], 422);
        }

        return DB::transaction(function () use ($validated, $order) {
            $order->load('items');

            $tableObj = !empty($validated['table_id']) ? TableManage::find($validated['table_id']) : null;
            $finalTableStr = $tableObj ? ($tableObj->table_number . ' (' . $tableObj->table_name . ')') : ($order->table_number ?: 'Restaurant Desk');

            $rfNumber = $this->generateUniqueBillNumber('RF');
            $customRemark = trim((string)($validated['remarks'] ?? ''));
            $rfRemark = $customRemark !== ''
                ? $customRemark
                : "Transferred from Room Service Bill {$order->order_number} ({$validated['billing_type']}).";
            $rmfRemark = "Transferred to Restaurant bill ({$rfNumber}).";

            // 1. Create new separate /RF PosOrder
            $rfOrder = PosOrder::create([
                'order_number' => $rfNumber,
                'order_type' => $tableObj ? 'Table Dine-in' : 'Takeaway',
                'is_kot' => false,
                'kot_number' => $order->kot_number,
                'kot_sequence' => 1,
                'table_number' => $finalTableStr,
                'table_id' => $tableObj?->id ?? $order->table_id,
                'room_id' => null,
                'booking_id' => null,
                'company_id' => $order->company_id,
                'company_name' => $order->company_name,
                'customer_name' => $order->customer_name ?: 'Guest',
                'customer_phone' => $order->customer_phone,
                'customer_gstin' => $order->customer_gstin,
                'privilege_card_no' => $order->privilege_card_no,
                'room_number' => null,
                'subtotal' => $order->subtotal,
                'discount_type' => $order->discount_type,
                'discount_percentage' => (float)($order->discount_percentage ?? 0),
                'discount_amount' => (float)($order->discount_amount ?? 0),
                'tax_percentage' => (float)($order->tax_percentage ?? 5),
                'tax_amount' => (float)($order->tax_amount ?? 0),
                'total_amount' => $order->total_amount,
                'billing_type' => $validated['billing_type'],
                'payment_status' => 'Paid',
                'status' => 'Completed',
                'server_name' => $order->server_name ?: 'POS Cashier',
                'special_instructions' => $rfRemark,
                'room_service_order_id' => null,
            ]);

            foreach ($order->items as $it) {
                PosOrderItem::create([
                    'pos_order_id' => $rfOrder->id,
                    'pos_item_id' => $it->pos_item_id,
                    'item_name' => $it->item_name,
                    'unit_price' => $it->unit_price,
                    'quantity' => $it->quantity,
                    'line_total' => $it->line_total,
                    'instructions' => $it->instructions,
                ]);
            }

            // Re-link child KOTs to the new /RF bill so Bill Print retains its KOTs
            PosOrder::where('parent_order_id', $order->id)->update(['parent_order_id' => $rfOrder->id]);

            // 2. If linked to RoomServiceOrder (or included in Room Tariff), reverse/cancel it from Room Folio
            if ($order->room_service_order_id) {
                $rsOrd = RoomServiceOrder::find($order->room_service_order_id);
                if ($rsOrd) {
                    if ($rsOrd->payment_status === 'Included in Room Tariff' && $rsOrd->booking_id) {
                        $bk = Booking::find($rsOrd->booking_id);
                        if ($bk) {
                            $amt = round((float)$rsOrd->total_amount);
                            $nights = max(1, (int)($bk->total_nights ?: 1));
                            $bk->room_rate = max(0, round((float)$bk->room_rate - ($amt / $nights), 2));
                            $bk->total_amount = max(0, round((float)$bk->total_amount - $amt));
                            $bk->payable_amount = max(0, round((float)$bk->payable_amount - $amt));
                            $bk->balance = max(0, round((float)$bk->balance - $amt));
                            $bk->save();
                        }
                    }
                    $rsOrd->update([
                        'order_status' => 'Cancelled',
                        'payment_status' => 'Transferred to RF',
                    ]);
                }
            }

            // 3. Zero-out original /RMF bill and mark as cancelled/transferred (shown in RED)
            $oldRmfVals = [
                'order_number' => $order->order_number,
                'total_amount' => (float)$order->total_amount,
                'payment_status' => $order->getOriginal('payment_status'),
            ];
            $order->update([
                'subtotal' => 0.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 0.00,
                'payment_status' => 'Transferred to RF',
                'special_instructions' => $rmfRemark,
            ]);

            ActivityLog::record('POS', 'transfer_to_rf', "RMF Bill {$order->order_number} transferred to Restaurant ({$rfNumber}).", $rfNumber, $order, $oldRmfVals, [
                'rf_bill_no' => $rfNumber,
                'payment_status' => 'Transferred to RF',
            ]);

            return response()->json([
                'success' => true,
                'message' => "Room Service bill {$order->order_number} transferred to Restaurant as separate bill {$rfNumber}.",
                'rf_bill_no' => $rfNumber,
            ]);
        });
    }
}
