<?php

namespace App\Http\Controllers\FrontOffice;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AppSetting;
use App\Models\HotelService;
use App\Models\ServiceCategory;
use App\Models\RoomServiceOrder;
use App\Models\RoomServiceOrderItem;
use App\Models\Room;
use App\Models\Booking;

class ServiceController extends Controller
{
    /**
     * Display the Front Office Extra Services & In-Room Dining module.
     */
    public function index(Request $request)
    {
        // 1. Hotel Services Catalog (Active only, and exclude services whose category is Inactive)
        $servicesQuery = HotelService::with('serviceCategory')
            ->where('status', 'Active')
            ->where(function ($q) {
                $q->whereNull('service_category_id')
                  ->orWhereHas('serviceCategory', fn($cq) => $cq->where('status', 'Active'));
            })
            ->orderBy('category')
            ->orderBy('name');
        if ($request->filled('category') && $request->category !== 'all') {
            $servicesQuery->where('category', $request->category);
        }
        $services = $servicesQuery->get();

        // 2. Extra Services Orders ONLY (exclude POS / In-Room Dining food orders)
        $extraServiceFilter = function ($q) {
            $q->whereHas('items', fn($iq) => $iq->whereNotNull('hotel_service_id'))
              ->orWhere(function ($sub) {
                  $sub->where(function ($sb) {
                      $sb->whereNull('served_by')->orWhere('served_by', '!=', 'POS Cashier');
                  })->where(function ($tn) {
                      $tn->whereNull('table_number')->orWhere('table_number', '');
                  });
              });
        };

        $ordersQuery = RoomServiceOrder::with(['room', 'booking.guest', 'items.service'])
            ->where($extraServiceFilter)
            ->latest();

        if ($request->filled('order_status') && $request->order_status !== 'all') {
            $ordersQuery->where('order_status', $request->order_status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $ordersQuery->where(function ($q) use ($s) {
                $q->where('order_number', 'like', "%{$s}%")
                  ->orWhere('room_number', 'like', "%{$s}%")
                  ->orWhere('guest_name', 'like', "%{$s}%");
            });
        }

        $roomOrders = $ordersQuery->get();

        // 3. Occupied & Active Rooms for fast order placement (primary/first guest prioritized)
        $activeRooms = Room::with([
            'activeBookings' => fn ($q) => $q->with(['guest.title', 'primaryBooking.guest.title'])
                ->orderByRaw("CASE WHEN status = 'Checked In' THEN 1 WHEN status = 'Stay Over' THEN 2 WHEN status = 'Arrived' THEN 3 WHEN status = 'Confirmed' THEN 4 ELSE 5 END")
                ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
                ->latest('id'),
            'categoryRelation',
        ])->orderBy('room_number')->get();

        // 4. KPIs (Extra Services only)
        $totalServicesCount = HotelService::where('status', 'Active')
            ->where(function ($q) {
                $q->whereNull('service_category_id')
                  ->orWhereHas('serviceCategory', fn($cq) => $cq->where('status', 'Active'));
            })->count();
        $activeRoomOrdersCount = RoomServiceOrder::where($extraServiceFilter)
            ->whereIn('order_status', ['Received', 'Preparing', 'Out for Delivery'])
            ->count();
        $deliveredOrdersCount = RoomServiceOrder::where($extraServiceFilter)
            ->where('order_status', 'Delivered')
            ->count();
        $totalServicesRevenue = (float) RoomServiceOrder::where($extraServiceFilter)->sum('total_amount');

        $allCategories = ServiceCategory::where('status', 'Active')
            ->orderBy('name')
            ->pluck('name')
            ->merge(
                HotelService::where('status', 'Active')
                    ->whereNull('service_category_id')
                    ->whereNotNull('category')
                    ->where('category', '!=', '')
                    ->distinct()
                    ->pluck('category')
            )
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        $defaultGstExtraServices = (float) AppSetting::get('default_gst_extra_services', 5.00);

        return view('frontoffice.services.index', compact(
            'services',
            'roomOrders',
            'activeRooms',
            'totalServicesCount',
            'activeRoomOrdersCount',
            'deliveredOrdersCount',
            'totalServicesRevenue',
            'allCategories',
            'defaultGstExtraServices'
        ));
    }

    /**
     * Store a new in-room dining or guest amenity order.
     */
    public function storeOrder(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'payment_status' => 'required|string',
            'served_by' => 'nullable|string|max:100',
            'special_instructions' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.service_id' => 'nullable|exists:hotel_services,id',
            'items.*.name' => 'nullable|string|max:255',
        ]);

        $room = Room::with([
            'activeBookings.guest.title',
            'activeBookings.primaryBooking.guest.title',
        ])->findOrFail($validated['room_id']);
        $booking = $room->primaryActiveBooking();
        $primaryGuest = $booking?->guest;
        $guestName = $primaryGuest
            ? trim(($primaryGuest->title?->name ? $primaryGuest->title->name . ' ' : '') . $primaryGuest->guest_name)
            : ($request->guest_name ?: 'Room ' . $room->room_number . ' Guest');

        return DB::transaction(function () use ($validated, $room, $booking, $guestName) {
            // Generate Order Number
            $orderCount = RoomServiceOrder::count() + 1;
            $orderNumber = 'ORD-' . date('Ymd') . '-' . str_pad($orderCount, 3, '0', STR_PAD_LEFT);

            // Compute line totals
            $subtotal = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $service = !empty($item['service_id']) ? HotelService::find($item['service_id']) : null;
                $name = $service ? $service->name : ($item['name'] ?? 'Extra Service Item');
                $price = (float) ($item['price'] ?? ($service ? $service->price : 0));
                $qty = (int) ($item['quantity'] ?? 1);
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;

                $itemsData[] = [
                    'hotel_service_id' => $service?->id,
                    'item_name' => $name,
                    'unit_price' => $price,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'instructions' => null,
                ];
            }

            $taxRate = (float) AppSetting::get('default_gst_extra_services', 5.00);
            $taxAmount = round($subtotal * ($taxRate / 100), 0);
            $totalAmount = round($subtotal + $taxAmount, 0);

            $order = RoomServiceOrder::create([
                'order_number' => $orderNumber,
                'room_id' => $room->id,
                'booking_id' => $booking?->id,
                'guest_name' => $guestName,
                'room_number' => (string) $room->room_number,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'payment_status' => $validated['payment_status'],
                'order_status' => 'Received',
                'delivery_time' => now()->addMinutes(35)->format('h:i A'),
                'special_instructions' => $validated['special_instructions'] ?? null,
                'served_by' => $validated['served_by'] ?? 'Room Service Desk',
            ]);

            foreach ($itemsData as $it) {
                $order->items()->create($it);
            }

            \App\Services\StaffLogService::record('extra_services', "Placed Room Service Order #{$orderNumber}", [
                'reference_no' => $orderNumber,
                'room_number'  => (string)$room->room_number,
                'guest_name'   => $guestName,
                'amount'       => $totalAmount,
                'details'      => count($itemsData) . " service item(s) | Payment: " . ($validated['payment_status'] ?? 'Pending'),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Order #{$orderNumber} placed successfully for Room {$room->room_number}!",
                'order' => $order->load('items'),
            ]);
        });
    }

    /**
     * Retrieve order details for modal dossier view.
     */
    public function getOrderDetails($id)
    {
        $order = RoomServiceOrder::with(['room', 'booking.guest', 'items.service'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'order' => $order,
        ]);
    }

    /**
     * Update order delivery progress status.
     */
    public function updateOrderStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'order_status' => 'required|in:Received,Preparing,Out for Delivery,Delivered,Cancelled',
        ]);

        $order = RoomServiceOrder::findOrFail($id);
        $order->order_status = $validated['order_status'];
        $order->save();

        return response()->json([
            'success' => true,
            'message' => "Order #{$order->order_number} status updated to {$order->order_status}.",
            'order' => $order,
        ]);
    }
}
