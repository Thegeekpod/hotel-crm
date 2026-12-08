<?php

namespace App\Http\Controllers\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\RoomCategory;
use App\Models\Floor;
use App\Models\Company;
use App\Models\IdCardType;
use App\Models\ReservationMode;
use App\Models\PaymentMode;
use App\Models\GstPercentage;
use App\Models\Plan;
use App\Models\Guest;
use App\Models\Booking;
use App\Models\PrivilegeMember;
use App\Models\Payment;
use App\Models\Settlement;
use App\Models\Checkout;
use App\Models\HousekeepingState;
use App\Models\OperationalStatus;
use App\Models\RoomHousekeepingHistory;
use App\Models\Room;
use App\Models\RoomOperationalHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ArrivalController extends Controller
{
    public function index(Request $request)
    {
        $categories = RoomCategory::where('status', 'Active')->get();
        $floors = Floor::where('status', 'Active')->orderBy('floor', 'asc')->get();
        $companies = Company::where('status', 'Active')->get();
        $idCardTypes = IdCardType::where('status', 'Active')->get();
        $reservationModes = ReservationMode::where('status', 'Active')->get();
        $paymentModes = PaymentMode::where('status', 'Active')->get();
        $plans = Plan::where('status', 'Active')->get();
        $rackRooms = Room::with(['categoryRelation', 'floorRelation', 'beddingConfigRelation'])->get()->map(function($r) {
            return [
                'id' => $r->id,
                'room' => $r->room_number,
                'rate' => (float)$r->rate,
                'category_id' => $r->category_id,
                'category' => $r->categoryRelation?->name ?? 'Standard',
                'type' => $r->categoryRelation?->name ?? 'Standard',
                'floor_id' => $r->floor_id,
                'floor' => $r->floorRelation?->floor ?? 1,
                'bedding_id' => $r->bedding_config_id,
                'bedding' => $r->beddingConfigRelation?->name ?? 'Standard',
                'status' => $r->status ?? 'available',
            ];
        })->toArray();

        $today = now()->toDateString();
        $dateParam = $request->query('date');

        // Fetch primary bookings (folio dossiers) whose check-in date matches chosen date or strictly future dates
        $query = Booking::with([
            'guest.title',
            'guest.nationality',
            'guest.idCardType',
            'room.categoryRelation',
            'room.floorRelation',
            'room.beddingConfigRelation',
            'categoryRelation',
            'company',
            'payments.paymentMode',
            'settlements',
            'plan',
            'registrationType',
            'reservationMode',
            'additionalBookings.guest.title',
            'additionalBookings.guest.nationality',
            'additionalBookings.guest.idCardType',
            'additionalBookings.room.categoryRelation',
            'additionalBookings.room.floorRelation',
            'additionalBookings.room.beddingConfigRelation',
            'additionalBookings.categoryRelation',
            'additionalBookings.plan',
        ])
        ->whereNull('primary_booking_id');

        // Arrivals Scoping: Exclude any bookings that are already Checked In, Stay Over, Checked Out, or Settled
        $query->whereNotIn('status', ['Checked In', 'Stay Over', 'Checked Out', 'Settlement Done']);

        if ($dateParam === 'all') {
            $selectedDate = 'all';
            // All upcoming arrivals (checkin/reserve date >= today)
            $arrivalScope = function ($q) use ($today) {
                $q->where(function ($sub) use ($today) {
                    $sub->whereDate('reserve_date', '>=', $today)
                        ->orWhereIn('status', ['Confirmed', 'Arrived', 'Pending']);
                });
            };
            $query->where($arrivalScope);
            $baseQuery = Booking::whereNull('primary_booking_id')
                ->whereNotIn('status', ['Checked In', 'Stay Over', 'Checked Out', 'Settlement Done'])
                ->where($arrivalScope);
        } else {
            // By default, strictly show TODAY's arrivals so tomorrow's arrivals are not seen today
            $selectedDate = $dateParam ?: $today;
            $query->whereDate('reserve_date', $selectedDate);
            $baseQuery = Booking::whereNull('primary_booking_id')
                ->whereNotIn('status', ['Checked In', 'Stay Over', 'Checked Out', 'Settlement Done'])
                ->whereDate('reserve_date', $selectedDate);
        }

        // Order chronologically by arrival date, then by ID
        $query->orderBy('reserve_date', 'asc')->orderBy('id', 'asc');

        if ($request->filled('status') && $request->status !== 'All') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $cleanRoom = ltrim(ltrim($s, 'Rr'), '-');
            $query->where(function ($q) use ($s, $cleanRoom) {
                $q->where('reserve_id', 'like', "%{$s}%")
                  ->orWhere('settle_number', 'like', "%{$s}%")
                  ->orWhereHas('guest', function ($gq) use ($s) {
                      $gq->where('guest_name', 'like', "%{$s}%")
                         ->orWhere('mobile', 'like', "%{$s}%")
                         ->orWhere('email', 'like', "%{$s}%")
                         ->orWhere('city', 'like', "%{$s}%");
                  })
                  ->orWhereHas('room', function ($rq) use ($s, $cleanRoom) {
                      $rq->where('room_number', 'like', "%{$s}%")
                         ->orWhere('room_number', 'like', "%{$cleanRoom}%");
                  })
                  ->orWhereHas('additionalBookings.guest', function ($agq) use ($s) {
                      $agq->where('guest_name', 'like', "%{$s}%")
                          ->orWhere('mobile', 'like', "%{$s}%");
                  })
                  ->orWhereHas('additionalBookings.room', function ($ar) use ($s, $cleanRoom) {
                      $ar->where('room_number', 'like', "%{$s}%")
                         ->orWhere('room_number', 'like', "%{$cleanRoom}%");
                  })
                  ->orWhereHas('company', function ($cq) use ($s) {
                      $cq->where('name', 'like', "%{$s}%")
                         ->orWhere('gstin', 'like', "%{$s}%");
                  });
            });
        }

        $guests = $query->get();

        // Ensure any booking that has a completed settlement reflects 'Settlement Done'
        foreach ($guests as $g) {
            $hasSettled = $g->settlements->where('status', 'Settled')->isNotEmpty()
                || ($g->settlements->isNotEmpty() && (float)$g->balance <= 0.01)
                || $g->payments->where('payment_type', 'Settlement')->isNotEmpty()
                || strtolower($g->status ?? '') === 'settlement done'
                || ((float)$g->balance <= 0.01 && (float)$g->payable_amount > 0 && ((float)$g->advance_amount > 0 || $g->payments->isNotEmpty()));
            if ($hasSettled && !in_array($g->status, ['Settlement Done', 'Checked Out'])) {
                $g->status = 'Settlement Done';
                $g->save();
            }
        }

        // Calculate statistics
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'confirmed' => (clone $baseQuery)->where('status', 'Confirmed')->count(),
            'arrived' => (clone $baseQuery)->where('status', 'Arrived')->count(),
            'checked_in' => (clone $baseQuery)->where('status', 'Checked In')->count(),
            'stay_over' => (clone $baseQuery)->where('status', 'Stay Over')->count(),
            'settlement_done' => (clone $baseQuery)->where('status', 'Settlement Done')->count(),
            'checked_out' => (clone $baseQuery)->where('status', 'Checked Out')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'Cancelled')->count(),
        ];

        return view('frontoffice.arrivals.index', compact(
            'guests',
            'stats',
            'selectedDate',
            'today',
            'categories',
            'floors',
            'companies',
            'idCardTypes',
            'reservationModes',
            'paymentModes',
            'plans',
            'rackRooms'
        ));
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|string|max:50',
        ]);

        $booking = Booking::with(['room', 'guest', 'settlements'])->findOrFail($id);
        $oldStatus = $booking->status ?: 'Confirmed';
        $newStatus = $validated['status'];

        // Find ALL related bookings under this reservation / room / guest dossier:
        $masterBookingId = $booking->primary_booking_id ?: $booking->id;
        $reserveId = $booking->reserve_id;
        $settleNumber = $booking->settle_number ?: $booking->folio_number;

        $allRelatedBookings = Booking::with(['room', 'guest', 'settlements', 'registrationType'])
            ->where(function ($q) use ($masterBookingId, $reserveId, $settleNumber) {
                $q->where('id', $masterBookingId)
                  ->orWhere('primary_booking_id', $masterBookingId);
                if (!empty($reserveId)) {
                    $q->orWhere('reserve_id', $reserveId);
                }
                if (!empty($settleNumber)) {
                    $q->orWhere('settle_number', $settleNumber);
                }
            })
            ->get();

        if ($allRelatedBookings->isEmpty()) {
            $allRelatedBookings = collect([$booking]);
        }

        // Strict Lock: Disallow modifying record once any related booking is Settlement Done, Settled, or Checked Out
        foreach ($allRelatedBookings as $relB) {
            $hasSettled = $relB->settlements()->where('status', 'Settled')->exists()
                || ($relB->settlements()->exists() && (float)$relB->balance <= 0.01)
                || $relB->payments()->where('payment_type', 'Settlement')->exists()
                || in_array(strtolower($relB->status ?? ''), ['settlement done', 'checked out'])
                || ((float)$relB->balance <= 0.01 && (float)$relB->payable_amount > 0 && ((float)$relB->advance_amount > 0 || $relB->payments()->exists()));

            if ($hasSettled || in_array($relB->status, ['Settlement Done', 'Checked Out'])) {
                return response()->json([
                    'success' => false,
                    'message' => "Record is locked. This reservation has completed settlement (status: '{$relB->status}') and cannot be modified.",
                    'error' => "Record is locked. This reservation has completed settlement (status: '{$relB->status}') and cannot be modified."
                ], 403);
            }
        }

        // Prevent checkout if there is still outstanding balance on any related booking (Allowed without settlement if registration type is Company)
        $isCompanyReg = $allRelatedBookings->contains(function ($b) {
            $regName = strtolower(trim($b->registrationType?->name ?? ''));
            return $regName === 'company' || !empty($b->company_id);
        });
        $totalOutstanding = $allRelatedBookings->sum(fn($b) => (float)$b->balance);
        if ($newStatus === 'Checked Out' && $totalOutstanding > 0.01 && !$isCompanyReg) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot check out reservation with outstanding balance of ₹ ' . number_format($totalOutstanding, 2) . '. Complete settlement first.',
                'error' => 'Cannot check out reservation with outstanding balance of ₹ ' . number_format($totalOutstanding, 2) . '. Complete settlement first.'
            ], 422);
        }

        // Strict Rule: Room MUST be assigned before checking in
        if ($newStatus === 'Checked In') {
            $hasUnassignedRoom = $allRelatedBookings->contains(function ($b) {
                return empty($b->room_id) || !$b->room;
            });
            if ($hasUnassignedRoom) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room is not assigned yet! Please assign a room from Arrivals before checking in.',
                    'error' => 'Room is not assigned yet! Please assign a room from Arrivals before checking in.'
                ], 422);
            }
        }

        // Synchronize status across ALL related bookings and guests
        foreach ($allRelatedBookings as $b) {
            $b->status = $newStatus;
            if ($newStatus === 'Checked In') {
                if (empty($b->checkin_date)) {
                    $b->checkin_date = now()->toDateString();
                }
                if (empty($b->checkin_time)) {
                    $b->checkin_time = now()->format('H:i');
                }
            } elseif ($newStatus === 'Checked Out') {
                $b->checkout_date = now()->toDateString();
                $b->checkout_time = now()->format('H:i');
            }
            $b->save();
        }

        // Collect all distinct rooms allocated across this reservation
        $allRoomIds = $allRelatedBookings->pluck('room_id')->filter()->unique();

        // If Arrived or Checked In, update room operational state to Active for ALL related rooms
        if (in_array($newStatus, ['Arrived', 'Checked In']) && $allRoomIds->isNotEmpty()) {
            $activeOp = OperationalStatus::where('name', 'like', '%Active%')->first();
            if ($activeOp) {
                foreach ($allRoomIds as $rId) {
                    RoomOperationalHistory::create([
                        'room_id' => $rId,
                        'operational_status_id' => $activeOp->id,
                    ]);
                }
            }
        }

        // If Checked Out, create checkout records & set dirty housekeeping state for ALL related bookings & rooms
        if ($newStatus === 'Checked Out') {
            $latestSettlement = Settlement::whereIn('booking_id', $allRelatedBookings->pluck('id'))->latest('id')->first();
            $dirtyState = HousekeepingState::where('name', 'like', '%dirty%')->first();

            foreach ($allRelatedBookings as $b) {
                $totalPaid = round((float)$b->advance_amount + (float)Payment::where('booking_id', $b->id)->where('payment_type', 'Settlement')->sum('amount'), 2);
                Checkout::firstOrCreate(
                    ['booking_id' => $b->id],
                    [
                        'guest_id' => $b->guest_id,
                        'room_id' => $b->room_id,
                        'settlement_id' => $latestSettlement?->id,
                        'checkout_date' => now()->toDateString(),
                        'checkout_time' => now()->format('H:i'),
                        'actual_checkout_at' => now(),
                        'total_nights' => $b->total_nights ?: 1,
                        'room_charges' => $b->total_amount ?: 0.00,
                        'extra_charges' => 0.00,
                        'late_checkout_charge' => 0.00,
                        'discount_amount' => $b->discount_amount ?: 0.00,
                        'tax_amount' => $b->gst_amount ?: 0.00,
                        'grand_total' => $b->payable_amount ?: 0.00,
                        'paid_amount' => $totalPaid ?: $b->payable_amount,
                        'balance_amount' => 0.00,
                        'status' => 'Completed',
                        'checked_out_by' => auth()->id(),
                        'remarks' => 'Checked out via Arrivals manager',
                    ]
                );
            }

            if ($dirtyState && $allRoomIds->isNotEmpty()) {
                foreach ($allRoomIds as $rId) {
                    RoomHousekeepingHistory::create([
                        'room_id' => $rId,
                        'housekeeping_status_id' => $dirtyState->id,
                        'start_time' => now(),
                        'status' => 'pending',
                    ]);
                }
            }
        }

        $badgeClass = match ($newStatus) {
            'Settlement Done' => 'settled',
            'Confirmed' => 'blue',
            'Arrived' => 'green',
            'Checked In' => 'cyan',
            'Stay Over' => 'yellow',
            'Checked Out' => 'purple',
            'Cancelled' => 'red',
            default => 'gray',
        };

        $guestNames = $allRelatedBookings->map(fn($b) => $b->guest?->guest_name)->filter()->unique()->values();
        $namesStr = $guestNames->implode(', ');

        return response()->json([
            'success' => true,
            'message' => "Reservation status updated to '{$newStatus}' for all {$allRelatedBookings->count()} guest(s) ({$namesStr}) and related rooms successfully.",
            'status' => $newStatus,
            'badge_class' => $badgeClass,
            'updated_count' => $allRelatedBookings->count(),
            'guests' => $guestNames,
            'is_locked' => in_array($newStatus, ['Settlement Done', 'Checked Out'])
        ]);
    }

    public function getDetails($id)
    {
        $booking = Booking::with([
            'guest.title',
            'guest.nationality',
            'guest.idCardType',
            'room.categoryRelation',
            'room.floorRelation',
            'room.beddingConfigRelation',
            'company',
            'plan',
            'registrationType',
            'reservationMode',
            'additionalBookings.guest.title',
            'additionalBookings.guest.nationality',
            'additionalBookings.guest.idCardType',
            'additionalBookings.room.categoryRelation',
            'additionalBookings.room.floorRelation',
            'additionalBookings.room.beddingConfigRelation',
            'additionalBookings.plan',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'guest' => $booking,
        ]);
    }

    /**
     * Get Available Rooms for an Unassigned / Arrival Booking stay window
     */
    public function getAvailableRooms(Request $request, $id)
    {
        $booking = Booking::with(['room', 'guest', 'plan', 'primaryBooking'])->findOrFail($id);
        $masterBooking = $booking->primary_booking_id ? $booking->primaryBooking : $booking;

        $checkinDate = $booking->reserve_date ?: ($masterBooking->reserve_date ?: now()->toDateString());
        $checkoutDate = $booking->checkout_date ?: ($masterBooking->checkout_date ?: Carbon::parse($checkinDate)->addDay()->toDateString());

        // Find conflicting rooms during this stay window from other reservations
        $conflictingRoomIds = Booking::where(function ($q) use ($checkinDate, $checkoutDate) {
                $q->whereDate('reserve_date', '<', $checkoutDate)
                  ->where(function ($sub) use ($checkinDate) {
                      $sub->whereDate('checkout_date', '>', $checkinDate)
                          ->orWhereNull('checkout_date');
                  });
            })
            ->where('reserve_id', '!=', $masterBooking->reserve_id)
            ->whereIn('status', ['Confirmed', 'Checked In', 'Arrived', 'Stay Over', 'Settlement Done'])
            ->whereNotNull('room_id')
            ->pluck('room_id')
            ->filter()
            ->unique()
            ->all();

        // Also exclude other rooms already taken under the same reservation
        $sameResRooms = Booking::where(function ($q) use ($masterBooking) {
                $q->where('id', $masterBooking->id)
                  ->orWhere('primary_booking_id', $masterBooking->id)
                  ->orWhere('reserve_id', $masterBooking->reserve_id);
            })
            ->where('id', '!=', $booking->id)
            ->whereNotNull('room_id')
            ->pluck('room_id')
            ->filter()
            ->all();

        $excludedRoomIds = array_unique(array_merge($conflictingRoomIds, $sameResRooms));

        $rooms = Room::with(['categoryRelation', 'floorRelation', 'beddingConfigRelation'])
            ->where('status', 'Active')
            ->whereNotIn('id', $excludedRoomIds)
            ->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'room_number' => $r->room_number,
                    'floor' => $r->floorRelation?->floor ?? ($r->floor ?? '1'),
                    'category' => $r->categoryRelation?->name ?? 'Standard',
                    'category_id' => $r->category_id,
                    'bedding' => $r->beddingConfigRelation?->name ?? 'Standard',
                    'rate' => (float)$r->rate,
                    'status' => $r->status,
                ];
            });

        $dCheckin = Carbon::parse($checkinDate)->startOfDay();
        $dCheckout = Carbon::parse($checkoutDate)->startOfDay();
        $nights = max(1, (int)$dCheckin->diffInDays($dCheckout, false));

        $privMember = null;
        if ($booking->guest?->privilege_card_no) {
            $privMember = PrivilegeMember::where('privilege_number', $booking->guest->privilege_card_no)->first();
        }

        return response()->json([
            'success' => true,
            'booking_id' => $booking->id,
            'reserve_id' => $masterBooking->reserve_id,
            'folio_number' => $masterBooking->settle_number ?: $masterBooking->folio_number,
            'guest_name' => $booking->guest?->guest_name ?? 'Guest',
            'mobile' => $booking->guest?->mobile ?? '',
            'id_card_type_id' => $booking->guest?->id_card_type_id,
            'id_card_type_name' => $booking->guest?->idCardType?->name ?? '',
            'id_card_number' => $booking->guest?->id_card_number ?? '',
            'id_card_types' => IdCardType::where('status', 'Active')->get(['id', 'name']),
            'has_privilege_card' => (bool)($booking->guest?->has_privilege_card ?? false),
            'privilege_card_no' => $booking->guest?->privilege_card_no ?? '',
            'privilege_room_discount_type' => $privMember?->room_discount_type ?? 'percentage',
            'privilege_room_discount_value' => (float)($privMember?->room_discount_value ?? 0),
            'privilege_food_discount_type' => $masterBooking->food_discount ?: ($privMember?->food_discount_type ?? 'percentage'),
            'privilege_food_discount_value' => (float)($masterBooking->food_value ?: ($privMember?->food_discount_value ?? 0)),
            'checkin_date' => Carbon::parse($checkinDate)->format('d M Y'),
            'checkout_date' => Carbon::parse($checkoutDate)->format('d M Y'),
            'nights' => $nights,
            'plan_id' => $booking->plan_id,
            'plan_name' => $booking->plan_name ?: ($booking->plan?->plan_name ?? 'Room Only (EP)'),
            'plan_price' => (float)($booking->plan_price ?? ($booking->plan?->price ?? 0)),
            'advance_amount' => (float)($masterBooking->advance_amount ?? 0),
            'discount_percentage' => (float)($masterBooking->discount_percentage ?? 0),
            'discount_amount' => (float)($masterBooking->discount_amount ?? 0),
            'gst_type' => $masterBooking->gst_type ?: 'exclusive',
            'gst_percentage' => (float)($masterBooking->gst_percentage ?? 0),
            'gst_percentage_id' => $masterBooking->gst_percentage_id,
            'remarks' => $masterBooking->remarks ?: '',
            'current_room_id' => $booking->room_id,
            'current_room_number' => $booking->room?->room_number,
            'current_category_id' => $booking->category_id ?: $booking->room?->category_id,
            'current_room_rate' => (float)($booking->room_rate ?: ($booking->room?->rate ?: 0)),
            'categories' => RoomCategory::where('status', 'Active')->get(['id', 'name']),
            'plans' => Plan::where('status', 'Active')->get(['id', 'plan_name', 'price']),
            'gst_percentages' => GstPercentage::where('status', 'Active')->orderBy('gst_percentage')->get(['id', 'gst_percentage']),
            'payment_modes' => PaymentMode::where('status', 'Active')->get(['id', 'name']),
            'available_rooms' => $rooms,
        ]);
    }

    /**
     * Dedicated Assign Room & Check-In Page
     */
    public function assignRoomPage(Request $request, $id)
    {
        $assignData = $this->getAvailableRooms($request, $id)->getData(true);
        $autoCheckIn = $request->boolean('checkin');
        return view('frontoffice.arrivals.assign-room', compact('assignData', 'autoCheckIn'));
    }

    /**
     * Assign Room or Room Category to an Arrival / Unassigned Booking and optionally Check In
     */
    public function assignRoom(Request $request, $id)
    {
        $validated = $request->validate([
            'room_id' => 'nullable|exists:rooms,id',
            'category_id' => 'nullable|exists:room_categories,id',
            'status' => 'nullable|string|in:Confirmed,Checked In',
            'room_rate' => 'nullable|numeric|min:0',
            'plan_id' => 'nullable|exists:plans,id',
            'gst_type' => 'nullable|string|in:inclusive,exclusive',
            'gst_percentage' => 'nullable|numeric|min:0|max:100',
            'gst_percentage_id' => 'nullable|exists:gst_percentages,id',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'advance_amount' => 'nullable|numeric|min:0',
            'payment_mode_id' => 'nullable|exists:payment_modes,id',
            'remarks' => 'nullable|string|max:500',
            'has_privilege_card' => 'nullable|boolean',
            'privilege_card_no' => 'nullable|string|max:100',
            'privilege_room_discount_type' => 'nullable|string|in:percentage,amount',
            'privilege_room_discount_value' => 'nullable|numeric|min:0',
            'privilege_food_discount_type' => 'nullable|string|in:percentage,amount',
            'privilege_food_discount_value' => 'nullable|numeric|min:0',
            'id_card_type_id' => 'nullable|exists:id_card_types,id',
            'id_card_number' => 'nullable|string|max:100',
        ]);

        $booking = Booking::with(['room', 'guest', 'plan', 'primaryBooking', 'additionalBookings', 'categoryRelation'])->findOrFail($id);
        $masterBooking = $booking->primary_booking_id ? $booking->primaryBooking : $booking;

        $newStatus = $validated['status'] ?? 'Confirmed';

        if ($newStatus === 'Checked In' && empty($validated['room_id'])) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a vacant room to check in the guest! Or click "Assign Room Only" to save room category and tariff.',
                'error' => 'Please select a vacant room to check in the guest!'
            ], 422);
        }

        $checkinDate = $booking->reserve_date ?: ($masterBooking->reserve_date ?: now()->toDateString());
        $checkoutDate = $booking->checkout_date ?: ($masterBooking->checkout_date ?: Carbon::parse($checkinDate)->addDay()->toDateString());

        $room = null;
        if (!empty($validated['room_id'])) {
            $room = Room::with(['categoryRelation', 'floorRelation', 'beddingConfigRelation'])->findOrFail($validated['room_id']);

            // Check availability of chosen room during stay window
            $hasConflict = Booking::where('room_id', $room->id)
                ->where('reserve_id', '!=', $masterBooking->reserve_id)
                ->whereIn('status', ['Confirmed', 'Checked In', 'Arrived', 'Stay Over', 'Settlement Done'])
                ->where(function ($q) use ($checkinDate, $checkoutDate) {
                    $q->whereDate('reserve_date', '<', $checkoutDate)
                      ->where(function ($sub) use ($checkinDate) {
                          $sub->whereDate('checkout_date', '>', $checkinDate)
                              ->orWhereNull('checkout_date');
                      });
                })
                ->exists();

            if ($hasConflict) {
                return response()->json([
                    'success' => false,
                    'message' => "Room #{$room->room_number} is already booked between {$checkinDate} and {$checkoutDate}. Please select another room.",
                    'error' => "Room #{$room->room_number} is already booked between {$checkinDate} and {$checkoutDate}."
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            if ($room) {
                $booking->room_id = $room->id;
                $booking->category_id = $room->category_id;
                // Keep Arrival's tariff if provided or already set on booking; only fallback to room default if 0
                if ($request->filled('room_rate')) {
                    $roomRate = (float)$request->input('room_rate');
                } elseif ((float)$booking->room_rate > 0) {
                    $roomRate = (float)$booking->room_rate;
                } else {
                    $roomRate = (float)$room->rate;
                }
            } else {
                // Room number is unassigned: save category and manual room rent
                $booking->room_id = null;
                if ($request->filled('category_id')) {
                    $booking->category_id = $validated['category_id'];
                }
                if ($request->filled('room_rate')) {
                    $roomRate = (float)$request->input('room_rate');
                } else {
                    $categoryRooms = Room::where('category_id', $booking->category_id)->first();
                    $roomRate = (float)($booking->room_rate ?: ($categoryRooms?->rate ?: 0));
                }
            }
            $booking->room_rate = round($roomRate, 0);

            // Meal Plan selection
            if ($request->filled('plan_id')) {
                $plan = Plan::find($request->input('plan_id'));
                if ($plan) {
                    $booking->plan_id = $plan->id;
                    $booking->plan_name = $plan->plan_name;
                    $booking->plan_price = (float)$plan->price;
                    $booking->plan_original_price = (float)$plan->price;
                    $planPrice = (float)$plan->price;
                } else {
                    $planPrice = (float)($booking->plan?->price ?? 0);
                }
            } else {
                $planPrice = (float)($booking->plan?->price ?? 0);
            }

            // Recalculate billing (Round Figure)
            $dCheckin = Carbon::parse($checkinDate)->startOfDay();
            $dCheckout = Carbon::parse($checkoutDate)->startOfDay();
            $nights = max(1, (int)$dCheckin->diffInDays($dCheckout, false));

            $roomTariff = round($booking->room_rate * $nights, 0);
            $mealPlanTotal = round($planPrice * $nights, 0);
            $grossTotal = round($roomTariff + $mealPlanTotal, 0);

            // Discount
            $discPct = $request->has('discount_percentage') ? (float)$request->input('discount_percentage', 0) : (float)$booking->discount_percentage;
            $discFixed = $request->has('discount_amount') ? (float)$request->input('discount_amount', 0) : (float)$booking->discount_amount;
            $discountAmt = 0.0;
            if ($discPct > 0) {
                $discountAmt = round(($grossTotal * $discPct) / 100, 0);
            } elseif ($discFixed > 0) {
                $discountAmt = min($grossTotal, round($discFixed, 0));
            }
            $taxableValue = max(0, round($grossTotal - $discountAmt, 0));

            // Dynamic GST (Inclusive vs Exclusive, split / 2 into CGST & SGST)
            $gstType = $request->input('gst_type', $booking->gst_type ?: 'exclusive');
            $gstPctId = $request->input('gst_percentage_id', $booking->gst_percentage_id);
            $gstPctModel = $gstPctId ? GstPercentage::find($gstPctId) : null;
            $gstPct = $request->has('gst_percentage')
                ? (float)$request->input('gst_percentage')
                : ($gstPctModel ? (float)$gstPctModel->gst_percentage : (float)($booking->gst_percentage ?? 0));

            if ($gstType === 'inclusive') {
                $payableAmount = round($taxableValue, 0);
                $gstAmount = $gstPct > 0 ? round($payableAmount - ($payableAmount / (1 + ($gstPct / 100))), 2) : 0.0;
            } else {
                $gstAmount = $gstPct > 0 ? round(($taxableValue * $gstPct) / 100, 0) : 0.0;
                $payableAmount = round($taxableValue + $gstAmount, 0);
            }

            // Update master billing values if this is the primary booking
            if ($booking->primary_booking_id === null) {
                $booking->total_amount = $grossTotal;
                $booking->discount_percentage = $discPct;
                $booking->discount_amount = $discountAmt;
                $booking->gst_type = $gstType;
                $booking->gst_percentage_id = $gstPctId;
                $booking->gst_percentage = $gstPct;
                $booking->gst_amount = $gstAmount;
                $booking->payable_amount = $payableAmount;
                if ($request->has('advance_amount')) {
                    $booking->advance_amount = round((float)$request->input('advance_amount', 0), 0);
                }
                if ($request->filled('remarks')) {
                    $booking->remarks = $request->input('remarks');
                }
                $advance = round((float)($booking->advance_amount ?? 0), 0);
                $booking->balance = max(0, round($payableAmount - $advance, 0));

                // Privilege Card & Food/Room Discount Sync
                $hasPriv = $request->boolean('has_privilege_card') || $request->filled('privilege_card_no');
                if ($hasPriv) {
                    $privCardNo = strtoupper(trim((string)$request->input('privilege_card_no')));
                    if (empty($privCardNo) && $booking->guest) {
                        $privCardNo = 'PRV-' . str_pad((string)$booking->guest->id, 4, '0', STR_PAD_LEFT);
                    }
                    $fDiscType = $request->input('privilege_food_discount_type', 'percentage');
                    $fDiscVal = (float)$request->input('privilege_food_discount_value', 0);
                    $rDiscType = $request->input('privilege_room_discount_type', 'percentage');
                    $rDiscVal = (float)$request->input('privilege_room_discount_value', 0);

                    if ($fDiscVal > 0) {
                        $booking->food_discount = $fDiscType;
                        $booking->food_value = $fDiscVal;
                    }
                    if ($booking->guest) {
                        $booking->guest->has_privilege_card = true;
                        $booking->guest->privilege_card_no = $privCardNo;
                        $booking->guest->save();

                        PrivilegeMember::updateOrCreate(
                            ['privilege_number' => $privCardNo],
                            [
                                'guest_name' => $booking->guest->guest_name ?: 'Guest',
                                'mobile' => $booking->guest->mobile,
                                'email' => $booking->guest->email,
                                'room_discount_type' => $rDiscType,
                                'room_discount_value' => $rDiscVal,
                                'food_discount_type' => $fDiscType,
                                'food_discount_value' => $fDiscVal,
                                'status' => 'Active',
                            ]
                        );
                    }
                }
            }

            // Status transition (e.g. 'Checked In' or keep 'Confirmed')
            $booking->status = $newStatus;
            if ($newStatus === 'Checked In' && $room) {
                if (empty($booking->checkin_date)) {
                    $booking->checkin_date = now()->toDateString();
                }
                if (empty($booking->checkin_time)) {
                    $booking->checkin_time = now()->format('H:i');
                }
                // Also update any child bookings to Checked In
                foreach ($booking->additionalBookings as $childB) {
                    $childB->status = 'Checked In';
                    $childB->checkin_date = $booking->checkin_date;
                    $childB->checkin_time = $booking->checkin_time;
                    $childB->save();
                }
            }

            if ($booking->guest && ($request->has('id_card_type_id') || $request->has('id_card_number'))) {
                if ($request->has('id_card_type_id')) {
                    $booking->guest->id_card_type_id = $validated['id_card_type_id'] ?? null;
                }
                if ($request->has('id_card_number')) {
                    $booking->guest->id_card_number = $validated['id_card_number'] ?? null;
                }
                $booking->guest->save();
            }

            $booking->save();
            DB::commit();

            $categoryName = $booking->categoryRelation?->name ?? ($room?->categoryRelation?->name ?? 'Category');
            if ($room) {
                $statusText = $booking->status === 'Checked In' ? 'assigned and guest checked in successfully' : "assigned successfully ({$categoryName})";
                $msg = "Room #{$room->room_number} {$statusText}!";
            } else {
                $msg = "Room category ({$categoryName}) and tariff saved successfully!";
            }

            return response()->json([
                'success' => true,
                'message' => $msg,
                'room_number' => $room?->room_number ?? 'Unassigned',
                'category' => $categoryName,
                'status' => $booking->status,
                'booking_id' => $booking->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to save room / tariff: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Record an Advance Deposit for a reservation & sync across Booking, Guest, Payment, and Settlement
     */
    public function recordAdvance(Request $request, $id)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_mode_id' => 'nullable|exists:payment_modes,id',
            'remarks' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($validated, $id) {
            $booking = Booking::with(['guest', 'payments'])->lockForUpdate()->findOrFail($id);

            if (in_array($booking->status, ['Cancelled', 'Checked Out'])) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot record advance for a {$booking->status} reservation.",
                ], 422);
            }

            $addAdvance = round((float) $validated['amount'], 2);
            $newAdvance = round((float) $booking->advance_amount + $addAdvance, 2);
            $payable = (float) $booking->payable_amount;
            $settlePaid = (float) $booking->payments()->where('payment_type', 'Settlement')->sum('amount');
            $newBalance = max(0, round($payable - $newAdvance - $settlePaid, 2));

            $booking->advance_amount = $newAdvance;
            $booking->balance = $newBalance;
            if ($booking->guest && ($request->has('id_card_type_id') || $request->has('id_card_number'))) {
                if ($request->has('id_card_type_id')) {
                    $booking->guest->id_card_type_id = $validated['id_card_type_id'] ?? null;
                }
                if ($request->has('id_card_number')) {
                    $booking->guest->id_card_number = $validated['id_card_number'] ?? null;
                }
                $booking->guest->save();
            }

            $booking->save();

            $folioNo = $booking->folio_number ?: ($booking->guest?->folio_number ?: ('SET-' . $booking->id));
            $payment = Payment::create([
                'guest_id' => $booking->guest_id,
                'booking_id' => $booking->id,
                'payment_mode_id' => $validated['payment_mode_id'] ?? null,
                'amount' => $addAdvance,
                'advance_amount' => $addAdvance,
                'balance' => $newBalance,
                'settle_number' => $folioNo,
                'folio_number' => $folioNo,
                'payment_remarks' => $validated['remarks'] ?? 'Advance deposit from Arrivals',
                'payment_date' => now()->toDateString(),
                'payment_time' => now()->format('H:i:s'),
                'payment_type' => 'Advance',
                'status' => 'Success',
            ]);

            $settlement = Settlement::where('booking_id', $booking->id)->first();
            if ($settlement) {
                $settlement->advance_amount = $newAdvance;
                $settlement->paid_amount = round($newAdvance + $settlePaid, 2);
                $settlement->balance_amount = $newBalance;
                $settlement->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Advance of ₹' . number_format($addAdvance, 2) . ' recorded successfully!',
                'booking_id' => $booking->id,
                'advance_amount' => $newAdvance,
                'balance' => $newBalance,
                'added_amount' => $addAdvance,
                'payment_id' => $payment->id,
            ]);
        });
    }

    /**
     * Dedicated Arrival / Reservation Details Page
     */
    public function viewPage($id)
    {
        $booking = Booking::with([
            'guest.title',
            'guest.nationality',
            'guest.idCardType',
            'guest.company',
            'room.categoryRelation',
            'room.floorRelation',
            'room.beddingConfigRelation',
            'company',
            'plan',
            'registrationType',
            'reservationMode',
            'payments.paymentMode',
            'settlements.paymentMode',
            'additionalBookings.guest.title',
            'additionalBookings.guest.nationality',
            'additionalBookings.guest.idCardType',
            'additionalBookings.room.categoryRelation',
            'additionalBookings.room.floorRelation',
            'additionalBookings.room.beddingConfigRelation',
            'additionalBookings.plan',
        ])->findOrFail($id);

        return view('frontoffice.arrivals.view', compact('booking'));
    }
}
