<?php

namespace App\Http\Controllers\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Floor;
use App\Models\RoomCategory;
use App\Models\Company;
use App\Models\IdCardType;
use App\Models\ReservationMode;
use App\Models\PaymentMode;
use App\Models\RegistrationType;
use App\Models\Title;
use App\Models\Nationality;
use App\Models\Amenity;
use App\Models\BeddingConfig;
use App\Models\Guest;
use App\Models\ArraivalService;
use App\Models\Booking;
use App\Models\BookingTariffSegment;
use App\Models\Payment;
use App\Models\Settlement;
use App\Models\Checkout;
use App\Models\HousekeepingState;
use App\Models\OperationalStatus;
use App\Models\RoomHousekeepingHistory;
use App\Models\RoomOperationalHistory;
use App\Models\GstPercentage;
use App\Models\Plan;
use App\Models\GuestUploadSession;
use App\Models\FoodAdvance;
use App\Services\FoodAdvanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Date filter handling: default to today (now()->toDateString())
        $selectedDate = $request->query('date', now()->toDateString());
        try {
            $selectedCarbon = \Carbon\Carbon::parse($selectedDate);
            $selectedDate = $selectedCarbon->toDateString();
        } catch (\Exception $e) {
            $selectedDate = now()->toDateString();
            $selectedCarbon = \Carbon\Carbon::parse($selectedDate);
        }
        $isToday = ($selectedDate === now()->toDateString());
        $prevDate = $selectedCarbon->copy()->subDay()->toDateString();
        $nextDate = $selectedCarbon->copy()->addDay()->toDateString();

        // Calculate dynamic shift based on current hour
        $hour = (int)date('H');
        if ($hour >= 7 && $hour < 15) {
            $currentShift = 'Morning Shift (07:00 - 15:00)';
            $shiftIcon = 'fa-sun';
            $shiftColor = '#fbc531';
        } elseif ($hour >= 15 && $hour < 23) {
            $currentShift = 'Evening Shift (15:00 - 23:00)';
            $shiftIcon = 'fa-cloud-sun';
            $shiftColor = '#f97316';
        } else {
            $currentShift = 'Night Shift (23:00 - 07:00)';
            $shiftIcon = 'fa-moon';
            $shiftColor = '#a78bfa';
        }

        $dbRooms = Room::with([
            'floorRelation',
            'categoryRelation',
            'beddingConfigRelation',
            'planRelation',
            'housekeepingHistories.housekeepingStatus',
            'operationalHistories.operationalStatus',
        ])->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')->get();

        // Preload all active bookings covering selectedDate grouped by room_id
        $activeGuestsByRoom = Booking::where(function ($q) use ($selectedDate) {
            $q->whereDate('reserve_date', '<=', $selectedDate)
              ->where(function ($co) use ($selectedDate) {
                  $co->whereDate('checkout_date', '>=', $selectedDate)
                     ->orWhereNull('checkout_date');
              });
        })
        ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
        ->with(['guest.title', 'guest.nationality', 'guest.idCardType', 'registrationType', 'company', 'plan', 'roomServiceOrders.items'])
        ->orderByRaw("CASE WHEN status = 'Checked In' THEN 1 WHEN status = 'Stay Over' THEN 2 WHEN status = 'Arrived' THEN 3 WHEN status = 'Confirmed' THEN 4 ELSE 5 END")
        ->orderBy('id', 'desc')
        ->get()
        ->groupBy('room_id');

        $floors = Floor::where('status', 'Active')->orderBy('floor', 'asc')->get();
        $categories = RoomCategory::where('status', 'Active')->get();
        $beddingConfigs = BeddingConfig::where('status', 'Active')->get();
        $amenitiesList = Amenity::where('status', 'Active')->get();
        $companies = Company::where('status', 'Active')->get();
        $idCardTypes = IdCardType::where('status', 'Active')->get();
        $reservationModes = ReservationMode::where('status', 'Active')->get();
        $paymentModes = PaymentMode::where('status', 'Active')->get();
        $plans = Plan::where('status', 'Active')->get();
        $registrationTypes = RegistrationType::where('status', 'Active')->get();
        $titles = Title::where('status', 'Active')->get();
        $nationalities = Nationality::where('status', 'Active')->get();
        $housekeepingStates = HousekeepingState::where('status', 'Active')->orderBy('name', 'asc')->get();
        $operationalStatuses = OperationalStatus::where('status', 'Active')->orderBy('name', 'asc')->get();
        $amenityMap = Amenity::pluck('name', 'id')->toArray();
        $nextReserveId = Booking::generateNextReserveId();

        $rackRooms = [];
        if ($dbRooms->isNotEmpty()) {
            foreach ($dbRooms as $r) {
                $roomNum = (string)$r->room_number;
                $floor = (string)($r->floorRelation?->floor ?? $r->floor ?? '1');
                $type = strtoupper($r->categoryRelation?->name ?? $r->category ?? 'DELUXE');
                $rate = (float)($r->rate > 0 ? $r->rate : 4500);

                $latestOp = $r->operationalHistories->sortByDesc('id')->first();
                $latestHk = $r->housekeepingHistories->sortByDesc('id')->first();
                
                // Get active guest(s) for this room on the selected date
                $activeGuests = $activeGuestsByRoom->get($r->id, collect());

                // If current guest has reserve_id or primary_booking_id, also find any other linked guests in this room
                $firstActiveGuest = $activeGuests->first();
                if ($firstActiveGuest) {
                    $resId = $firstActiveGuest->reserve_id;
                    $primaryId = $firstActiveGuest->primary_booking_id ?: $firstActiveGuest->id;
                    $linkedGuests = Booking::where('room_id', $r->id)
                        ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
                        ->where(function ($q) use ($resId, $primaryId) {
                            $q->where('id', $primaryId)
                              ->orWhere('primary_booking_id', $primaryId);
                            if ($resId) {
                                $q->orWhere('reserve_id', $resId);
                            }
                        })
                        ->with(['guest.title', 'guest.nationality', 'guest.idCardType', 'registrationType', 'company', 'plan', 'roomServiceOrders.items'])
                        ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
                        ->orderBy('id')
                        ->get();
                    if ($linkedGuests->isNotEmpty()) {
                        $activeGuests = $linkedGuests;
                    }
                }

                $guestsList = [];
                foreach ($activeGuests as $idx => $gModel) {
                    $fullName = ($gModel->title?->name ? $gModel->title->name . ' ' : '') . $gModel->guest_name;
                    $regName = $gModel->registrationType?->name ?? 'New';
                    $compName = $gModel->company?->name ?? $gModel->new_company_name ?? '';

                    $resDateStr = $gModel->reserve_date ? (is_string($gModel->reserve_date) ? date('d M, Y', strtotime($gModel->reserve_date)) : $gModel->reserve_date->format('d M, Y')) : null;
                    $resTimeStr = $gModel->reserve_time ? date('h:i A', strtotime($gModel->reserve_time)) : null;
                    $outDateStr = $gModel->checkout_date ? (is_string($gModel->checkout_date) ? date('d M, Y', strtotime($gModel->checkout_date)) : $gModel->checkout_date->format('d M, Y')) : null;
                    $outTimeStr = $gModel->checkout_time ? date('h:i A', strtotime($gModel->checkout_time)) : null;

                    $checkinDisplay = $resDateStr ? ($resDateStr . ($resTimeStr ? ' • ' . $resTimeStr : '')) : null;
                    $checkoutDisplay = $outDateStr ? ($outDateStr . ($outTimeStr ? ' • ' . $outTimeStr : '')) : null;

                    // Query room service & extra services orders for this booking/room
                    $resBookingIds = collect([$gModel->id]);
                    if ($gModel->reserve_id) {
                        $otherResIds = Booking::where('reserve_id', $gModel->reserve_id)->pluck('id');
                        $resBookingIds = $resBookingIds->concat($otherResIds)->unique();
                    }

                    $roomServiceOrders = \App\Models\RoomServiceOrder::with('items')
                        ->where(function ($q) use ($resBookingIds, $r, $gModel) {
                            $q->whereIn('booking_id', $resBookingIds);
                            if ($r && $r->id) {
                                $q->orWhere(function ($sq) use ($r, $gModel) {
                                    $sq->where('room_id', $r->id);
                                    if ($gModel->reserve_date) {
                                        $sq->whereDate('created_at', '>=', $gModel->reserve_date);
                                    }
                                    if ($gModel->checkout_date) {
                                        $sq->whereDate('created_at', '<=', $gModel->checkout_date);
                                    }
                                });
                            }
                        })
                        ->where('order_status', '!=', 'Cancelled')
                        ->latest()
                        ->get();

                    $billingOwner = $gModel->primary_booking_id
                        ? (Booking::find($gModel->primary_booking_id) ?? $gModel)
                        : $gModel;

                    $extraServiceCharges = (float) $roomServiceOrders->where('payment_status', 'Charged to Room Folio')->sum('total_amount');
                    $faSummary = FoodAdvanceService::calculateSummary($billingOwner, $resBookingIds->all(), $roomServiceOrders);
                    $effectiveExtra = $faSummary['has_food_advance'] ? $faSummary['excess_total'] : $extraServiceCharges;
                    $unusedFoodAdvanceCredit = $faSummary['has_food_advance'] ? $faSummary['unused_advance'] : 0.00;
                    $effectiveBalance = max(0, round((float)$billingOwner->balance + $effectiveExtra - $unusedFoodAdvanceCredit, 2));

                    $serviceOrdersList = $roomServiceOrders->map(function ($ro) {
                        return [
                            'id' => $ro->id,
                            'order_number' => $ro->order_number,
                            'room_number' => $ro->room_number,
                            'table_number' => $ro->table_number,
                            'guest_name' => $ro->guest_name,
                            'date' => $ro->created_at ? $ro->created_at->format('d M Y, h:i A') : 'N/A',
                            'subtotal' => (float)$ro->subtotal,
                            'tax_amount' => (float)$ro->tax_amount,
                            'total_amount' => (float)$ro->total_amount,
                            'payment_status' => $ro->payment_status,
                            'order_status' => $ro->order_status,
                            'items' => $ro->items->map(function ($it) {
                                return [
                                    'item_name' => $it->item_name,
                                    'unit_price' => (float)$it->unit_price,
                                    'quantity' => (int)$it->quantity,
                                    'line_total' => (float)$it->line_total,
                                ];
                            })->all(),
                        ];
                    })->values()->all();

                    $guestsList[] = [
                        'id' => $gModel->id,
                        'guest_id' => $gModel->guest_id,
                        'name' => $fullName,
                        'raw_name' => $gModel->guest_name,
                        'title' => $gModel->title?->name ?? '',
                        'state' => $gModel->status ?: 'Confirmed',
                        'folio' => $gModel->settle_number ?: $gModel->folio_number ?: ('SET-' . $roomNum . '-100'),
                        'settle_number' => $gModel->settle_number ?: $gModel->folio_number ?: ('SET-' . $roomNum . '-100'),
                        'balance' => (float)$billingOwner->balance,
                        'mobile' => $gModel->mobile,
                        'email' => $gModel->email,
                        'city' => $gModel->city,
                        'address' => $gModel->guest_address,
                        'id_card_type' => $gModel->idCardType?->name,
                        'id_card_number' => $gModel->id_card_number,
                        'has_privilege_card' => (bool)$gModel->has_privilege_card,
                        'privilege_card_no' => $gModel->privilege_card_no,
                        'reserve_id' => $gModel->reserve_id,
                        'advance' => (float)$billingOwner->advance_amount,
                        'room_rate' => (float)($gModel->room_rate ?? 0),
                        'total_amount' => (float)$billingOwner->total_amount,
                        'discount_percentage' => (float)$billingOwner->discount_percentage,
                        'discount_amount' => (float)$billingOwner->discount_amount,
                        'gst_type' => $billingOwner->gst_type ?: 'exclusive',
                        'gst_percentage' => (float)$billingOwner->gst_percentage,
                        'gst_amount' => (float)$billingOwner->gst_amount,
                        'payable_amount' => (float)$billingOwner->payable_amount,
                        'is_primary' => empty($gModel->primary_guest_id) || $idx === 0,
                        'registration_type_id' => $gModel->registration_type_id,
                        'registration_type' => $regName,
                        'company' => $compName,
                        'plan_id' => $gModel->plan_id,
                        'plan_name' => $gModel->plan_name ?: ($gModel->plan?->plan_name ?? ''),
                        'plan_price' => (float)($gModel->plan_price ?? 0),
                        'plan_original_price' => (float)($gModel->plan_original_price ?? ($gModel->plan_price ?? 0)),
                        'plan_discount_amount' => (float)($gModel->plan_discount_amount ?? 0),
                        'reserve_date' => $resDateStr,
                        'reserve_time' => $resTimeStr,
                        'checkout_date' => $outDateStr,
                        'checkout_time' => $outTimeStr,
                        'checkin_display' => $checkinDisplay,
                        'checkout_display' => $checkoutDisplay,
                        'total_nights' => $gModel->total_nights,
                        'extra_service_charges' => $effectiveExtra,
                        'unused_food_advance_credit' => $unusedFoodAdvanceCredit,
                        'effective_balance' => $effectiveBalance,
                        'food_advance' => $faSummary,
                        'room_service_orders' => $serviceOrdersList,
                    ];
                }

                $guest = !empty($guestsList) ? $guestsList[0] : null;

                $opName = $latestOp?->operationalStatus?->name ?? '';
                $hkName = $latestHk?->housekeepingStatus?->name ?? '';

                $isOpBlocked = (bool)preg_match('/block|blok|maintenance|order/i', $opName);
                $isCleanHk = (bool)preg_match('/clean|sanit|ready|inspect/i', $hkName) && stripos($hkName, 'Dirty') === false;
                $isDirtyHk = stripos($hkName, 'Dirty') !== false || ($latestHk && $latestHk->status === 'pending' && !$isCleanHk);

                if ($isOpBlocked) {
                    $status = 'blocked';
                    $cleaning = 'Blocked';
                } elseif ($guest) {
                    $status = 'occupied';
                    $cleaning = $isDirtyHk ? 'Dirty' : 'Cleaned';
                } elseif ($isDirtyHk) {
                    $status = 'dirty';
                    $cleaning = 'Dirty';
                } elseif ($r->status === 'Inactive' && empty($opName)) {
                    $status = 'blocked';
                    $cleaning = 'Blocked';
                } else {
                    $status = 'available';
                    $cleaning = 'Cleaned';
                }

                $roomAmenitiesNames = [];
                if (is_array($r->amenities)) {
                    foreach ($r->amenities as $amnId) {
                        if (isset($amenityMap[$amnId])) {
                            $roomAmenitiesNames[] = $amenityMap[$amnId];
                        } elseif (is_string($amnId)) {
                            $roomAmenitiesNames[] = $amnId;
                        }
                    }
                }

                $rackRooms[] = [
                    'id' => $r->id,
                    'room' => $roomNum,
                    'floor_id' => $r->floor_id ?? ($r->floorRelation?->id),
                    'floor' => (string)$floor,
                    'floor_name' => $r->floorRelation?->name ?? ('Floor ' . $floor),
                    'category_id' => $r->category_id ?? ($r->categoryRelation?->id),
                    'category' => $r->categoryRelation?->name ?? $r->category ?? 'Deluxe',
                    'plan_id' => $r->plan_id,
                    'plan_name' => $r->planRelation?->plan_name,
                    'plan_price' => (float)($r->planRelation?->price ?? 0),
                    'type' => $type,
                    'cleaning' => $cleaning,
                    'status' => $status,
                    'operational_status_id' => $latestOp?->operational_status_id,
                    'operational_status' => $opName ?: ($status === 'blocked' ? 'Out of Order / Blocked' : 'Active In-Service'),
                    'housekeeping_status_id' => $latestHk?->housekeeping_status_id,
                    'housekeeping_status' => $hkName ?: ($status === 'dirty' ? 'Dirty / Cleaning Due' : 'Cleaned & Inspected'),
                    'rate' => $rate,
                    'guest' => $guest,
                    'guests' => $guestsList,
                    'registration_type' => $guest ? ($guest['registration_type'] ?? 'New') : null,
                    'registration_type_id' => $guest ? ($guest['registration_type_id'] ?? null) : null,
                    'company' => $guest ? ($guest['company'] ?? null) : null,
                    'checkin_display' => $guest ? ($guest['checkin_display'] ?? null) : null,
                    'checkout_display' => $guest ? ($guest['checkout_display'] ?? null) : null,
                    'reserve_date' => $guest ? ($guest['reserve_date'] ?? null) : null,
                    'reserve_time' => $guest ? ($guest['reserve_time'] ?? null) : null,
                    'checkout_date' => $guest ? ($guest['checkout_date'] ?? null) : null,
                    'checkout_time' => $guest ? ($guest['checkout_time'] ?? null) : null,
                    'total_nights' => $guest ? ($guest['total_nights'] ?? null) : null,
                    'bedding' => $r->beddingConfigRelation?->name ?? $r->bedding_config ?? 'King Size Master (72x78)',
                    'bedding_id' => $r->bedding_config_id,
                    'max_adults' => (int)($r->beddingConfigRelation?->max_adults ?? 2),
                    'max_children' => (int)($r->beddingConfigRelation?->max_children ?? 1),
                    'max_pax' => (int)($r->beddingConfigRelation?->max_total ?? 3),
                    'amenity_ids' => is_array($r->amenities) ? array_map('strval', $r->amenities) : [],
                    'amenities' => $roomAmenitiesNames,
                    'extra_service_charges' => $guest ? ($guest['extra_service_charges'] ?? 0) : 0,
                    'room_service_orders' => $guest ? ($guest['room_service_orders'] ?? []) : [],
                ];
            }
        }

        // Unassigned / partial arrivals for selectedDate (remaining unassigned room holds)
        $unassignedArrivals = Booking::with('additionalBookings')
            ->whereNull('primary_booking_id')
            ->where(function ($q) use ($selectedDate) {
                $q->whereDate('reserve_date', '<=', $selectedDate)
                  ->where(function ($co) use ($selectedDate) {
                      $co->whereDate('checkout_date', '>=', $selectedDate)
                         ->orWhereNull('checkout_date');
                  });
            })
            ->where(function ($q) {
                $q->whereNull('room_id')
                  ->orWhere('requested_rooms', '>', 1);
            })
            ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In'])
            ->get();

        $unassignedArrivalsCount = $unassignedArrivals->sum(fn($ua) => $ua->getRoomQuotaSummary()['held_unassigned_slots']);

        $totalRooms = count($rackRooms);
        $physicalOccupiedCount = count(array_filter($rackRooms, fn($rm) => $rm['status'] === 'occupied'));
        $blockedCount = count(array_filter($rackRooms, fn($rm) => $rm['status'] === 'blocked'));
        $dirtyCount = count(array_filter($rackRooms, fn($rm) => $rm['status'] === 'dirty'));
        $physicalAvailableCount = count(array_filter($rackRooms, fn($rm) => $rm['status'] === 'available'));
        $physicalVacantCount = $physicalAvailableCount + $dirtyCount;

        // Dynamic Inventory Protection:
        // Each unassigned confirmed arrival reserves/holds 1 room from available/vacant inventory,
        // and counts towards total occupied/reserved rooms until cancelled or checked in.
        $occupiedCount = $physicalOccupiedCount + $unassignedArrivalsCount;
        $availableCount = max(0, $physicalAvailableCount - $unassignedArrivalsCount);
        $vacantCount = max(0, $physicalVacantCount - $unassignedArrivalsCount);

        $totalPax = 0;
        foreach ($rackRooms as $rm) {
            if ($rm['status'] === 'occupied') {
                $totalPax += !empty($rm['guest']) ? 2 : 1;
            }
        }
        $totalPax += ($unassignedArrivalsCount * 2);

        $cleanedCount = $availableCount + $occupiedCount;
        $cleanRatio = ($dirtyCount + $cleanedCount > 0) ? ($cleanedCount . '/' . ($dirtyCount + $cleanedCount)) : '0/0';

        $stats = [
            'total' => $totalRooms,
            'occupied' => $occupiedCount,
            'physical_occupied' => $physicalOccupiedCount,
            'blocked' => $blockedCount,
            'dirty' => $dirtyCount,
            'available' => $availableCount,
            'physical_available' => $physicalAvailableCount,
            'vacant' => $vacantCount,
            'physical_vacant' => $physicalVacantCount,
            'arrival_hold' => $unassignedArrivalsCount,
            'expected_arrival' => Booking::where(function ($q) use ($selectedDate) {
                $q->whereDate('checkin_date', $selectedDate)
                  ->orWhere(function ($sub) use ($selectedDate) {
                      $sub->whereNull('checkin_date')->whereDate('reserve_date', $selectedDate);
                  });
            })->where('status', 'Confirmed')->count(),
            'expected_departure' => Booking::whereDate('checkout_date', $selectedDate)->whereIn('status', ['Stay Over', 'Arrived', 'Checked In', 'Settlement Done'])->count(),
            'rooms_to_sale' => $vacantCount,
            'checked_in' => Booking::where(function ($q) use ($selectedDate) {
                $q->whereDate('checkin_date', $selectedDate)
                  ->orWhere(function ($sub) use ($selectedDate) {
                      $sub->whereNull('checkin_date')->whereDate('reserve_date', $selectedDate);
                  });
            })->whereIn('status', ['Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])->count(),
            'checked_out' => Booking::whereDate('checkout_date', $selectedDate)->where('status', 'Checked Out')->count(),
            'total_pax' => $totalPax > 0 ? $totalPax : 0,
            'cleaned_ratio' => $cleanRatio,
            'percentages' => [
                'occupied' => $totalRooms > 0 ? round(($occupiedCount / $totalRooms) * 100, 2) : 0,
                'available' => $totalRooms > 0 ? round(($availableCount / $totalRooms) * 100, 2) : 0,
                'blocked' => $totalRooms > 0 ? round(($blockedCount / $totalRooms) * 100, 2) : 0,
                'dirty' => $totalRooms > 0 ? round(($dirtyCount / $totalRooms) * 100, 2) : 0,
            ],
        ];

        $selectedStatus = strtolower($request->query('status', 'all'));
        $selectedType = strtoupper($request->query('type', 'ALL'));
        $selectedFloor = $request->query('floor', 'ALL');
        $selectedBedding = $request->query('bedding', 'ALL');
        $selectedPax = $request->query('pax', 'ALL');
        $selectedAmenity = $request->query('amenity', 'ALL');
        $searchQuery = trim($request->query('search', ''));

        // Filter $rackRooms collection based on backend request parameters
        $filteredRooms = array_filter($rackRooms, function($rm) use ($selectedStatus, $selectedType, $selectedFloor, $selectedBedding, $selectedPax, $selectedAmenity, $searchQuery) {
            // Status Filter
            if ($selectedStatus !== 'all' && $selectedStatus !== '') {
                if ($selectedStatus === 'vacant') {
                    if ($rm['status'] !== 'available' && $rm['status'] !== 'dirty') {
                        return false;
                    }
                } elseif ($rm['status'] !== $selectedStatus) {
                    return false;
                }
            }

            // Type / Category Filter
            if ($selectedType !== 'ALL' && $selectedType !== '') {
                $rmType = strtoupper($rm['type']);
                $rmCat = strtoupper($rm['category']);
                if ($rmType !== $selectedType && $rmCat !== $selectedType && strval($rm['category_id']) !== strval($selectedType)) {
                    return false;
                }
            }

            // Floor Filter
            if ($selectedFloor !== 'ALL' && $selectedFloor !== '') {
                if (strval($rm['floor']) !== strval($selectedFloor) && strval($rm['floor_id']) !== strval($selectedFloor)) {
                    return false;
                }
            }

            // Bedding Config Filter
            if ($selectedBedding !== 'ALL' && $selectedBedding !== '') {
                if (strval($rm['bedding_id']) !== strval($selectedBedding) && stripos($rm['bedding'], $selectedBedding) === false) {
                    return false;
                }
            }

            // Pax Capacity Filter
            if ($selectedPax !== 'ALL' && $selectedPax !== '') {
                if (str_ends_with($selectedPax, '+')) {
                    $minPax = (int)$selectedPax;
                    if ($rm['max_pax'] < $minPax) {
                        return false;
                    }
                } else {
                    if (strval($rm['max_pax']) !== strval($selectedPax)) {
                        return false;
                    }
                }
            }

            // Amenity Filter
            if ($selectedAmenity !== 'ALL' && $selectedAmenity !== '') {
                $hasAmenity = false;
                if (in_array(strval($selectedAmenity), $rm['amenity_ids'] ?? [], true)) {
                    $hasAmenity = true;
                } else {
                    foreach ($rm['amenities'] as $aName) {
                        if (stripos($aName, $selectedAmenity) !== false || strval($selectedAmenity) === strval($aName)) {
                            $hasAmenity = true;
                            break;
                        }
                    }
                }
                if (!$hasAmenity) {
                    return false;
                }
            }

            // Search Query (Room Number, Type, Guest Name, Bedding)
            if ($searchQuery !== '') {
                $q = strtolower($searchQuery);
                $matchRoom = str_contains(strtolower($rm['room']), $q);
                $matchType = str_contains(strtolower($rm['type']), $q) || str_contains(strtolower($rm['category']), $q);
                $matchGuest = !empty($rm['guest']['name']) && str_contains(strtolower($rm['guest']['name']), $q);
                $matchBedding = str_contains(strtolower($rm['bedding']), $q);

                if (!$matchRoom && !$matchType && !$matchGuest && !$matchBedding) {
                    return false;
                }
            }

            return true;
        });

        $rackRooms = array_values($filteredRooms);
        $gstPercentages = GstPercentage::where('status', 'Active')->orderBy('gst_percentage', 'asc')->get();

        return view('frontoffice.dashboard.index', compact(
            'rackRooms',
            'floors',
            'categories',
            'beddingConfigs',
            'amenitiesList',
            'companies',
            'idCardTypes',
            'reservationModes',
            'paymentModes',
            'plans',
            'gstPercentages',
            'registrationTypes',
            'titles',
            'nationalities',
            'housekeepingStates',
            'operationalStatuses',
            'stats',
            'nextReserveId',
            'selectedStatus',
            'selectedType',
            'selectedFloor',
            'selectedBedding',
            'selectedPax',
            'selectedAmenity',
            'searchQuery',
            'selectedDate',
            'isToday',
            'prevDate',
            'nextDate',
            'currentShift',
            'shiftIcon',
            'shiftColor'
        ));
    }

    /**
     * Dedicated Reserve Page: View only booked / checked-in rooms with From & To date filter
     */
    public function checkinPage(Request $request)
    {
        return app(ArrivalController::class)->createPage($request, 'checkin');
    }

    public function reserve(Request $request)
    {
        $today = now()->toDateString();
        $fromDate = $request->query('from_date', $request->query('date', $today));
        $toDate = $request->query('to_date', $request->query('date', $today));

        try {
            $fromCarbon = \Carbon\Carbon::parse($fromDate);
            $fromDate = $fromCarbon->toDateString();
        } catch (\Exception $e) {
            $fromDate = $today;
            $fromCarbon = \Carbon\Carbon::parse($fromDate);
        }

        try {
            $toCarbon = \Carbon\Carbon::parse($toDate);
            $toDate = $toCarbon->toDateString();
        } catch (\Exception $e) {
            $toDate = $fromDate;
            $toCarbon = \Carbon\Carbon::parse($toDate);
        }

        // Ensure fromDate <= toDate
        if ($fromDate > $toDate) {
            $temp = $fromDate;
            $fromDate = $toDate;
            $toDate = $temp;
            $fromCarbon = \Carbon\Carbon::parse($fromDate);
            $toCarbon = \Carbon\Carbon::parse($toDate);
        }

        $isToday = ($fromDate === $today && $toDate === $today);

        // Calculate dynamic shift based on current hour
        $hour = (int)date('H');
        if ($hour >= 7 && $hour < 15) {
            $currentShift = 'Morning Shift (07:00 - 15:00)';
            $shiftIcon = 'fa-sun';
            $shiftColor = '#fbc531';
        } elseif ($hour >= 15 && $hour < 23) {
            $currentShift = 'Evening Shift (15:00 - 23:00)';
            $shiftIcon = 'fa-cloud-sun';
            $shiftColor = '#f97316';
        } else {
            $currentShift = 'Night Shift (23:00 - 07:00)';
            $shiftIcon = 'fa-moon';
            $shiftColor = '#a78bfa';
        }

        $dbRooms = Room::with([
            'floorRelation',
            'categoryRelation',
            'beddingConfigRelation',
            'planRelation',
            'housekeepingHistories.housekeepingStatus',
            'operationalHistories.operationalStatus',
        ])->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')->get();

        $totalRoomsCount = $dbRooms->count();

        // Preload all active bookings covering the from_date to to_date range grouped by room_id
        $activeGuestsByRoom = Booking::where(function ($q) use ($fromDate, $toDate) {
            $q->whereDate('reserve_date', '<=', $toDate)
              ->where(function ($co) use ($fromDate) {
                  $co->whereDate('checkout_date', '>=', $fromDate)
                     ->orWhereNull('checkout_date');
              });
        })
        ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
        ->whereNotNull('room_id')
        ->with(['guest.title', 'guest.nationality', 'guest.idCardType', 'registrationType', 'company', 'plan'])
        ->orderByRaw("CASE WHEN status = 'Checked In' THEN 1 WHEN status = 'Stay Over' THEN 2 WHEN status = 'Arrived' THEN 3 WHEN status = 'Confirmed' THEN 4 ELSE 5 END")
        ->orderBy('id', 'desc')
        ->get()
        ->groupBy('room_id');

        $floors = Floor::where('status', 'Active')->orderBy('floor', 'asc')->get();
        $categories = RoomCategory::where('status', 'Active')->get();
        $beddingConfigs = BeddingConfig::where('status', 'Active')->get();
        $amenitiesList = Amenity::where('status', 'Active')->get();
        $companies = Company::where('status', 'Active')->get();
        $idCardTypes = IdCardType::where('status', 'Active')->get();
        $reservationModes = ReservationMode::where('status', 'Active')->get();
        $paymentModes = PaymentMode::where('status', 'Active')->get();
        $plans = Plan::where('status', 'Active')->get();
        $registrationTypes = RegistrationType::where('status', 'Active')->get();
        $titles = Title::where('status', 'Active')->get();
        $nationalities = Nationality::where('status', 'Active')->get();
        $housekeepingStates = HousekeepingState::where('status', 'Active')->orderBy('name', 'asc')->get();
        $operationalStatuses = OperationalStatus::where('status', 'Active')->orderBy('name', 'asc')->get();
        $amenityMap = Amenity::pluck('name', 'id')->toArray();
        $nextReserveId = Booking::generateNextReserveId();

        $rackRooms = [];
        if ($dbRooms->isNotEmpty()) {
            foreach ($dbRooms as $r) {
                // In Reserve view: ONLY include rooms that are booked / checked-in!
                if (!$activeGuestsByRoom->has($r->id)) {
                    continue;
                }

                $activeGuests = $activeGuestsByRoom->get($r->id, collect());
                if ($activeGuests->isEmpty()) {
                    continue;
                }

                $roomNum = (string)$r->room_number;
                $floor = (string)($r->floorRelation?->floor ?? $r->floor ?? '1');
                $type = strtoupper($r->categoryRelation?->name ?? $r->category ?? 'DELUXE');
                $rate = (float)($r->rate > 0 ? $r->rate : 4500);

                $latestOp = $r->operationalHistories->sortByDesc('id')->first();
                $latestHk = $r->housekeepingHistories->sortByDesc('id')->first();

                // If current guest has reserve_id or primary_booking_id, also find any other linked guests in this room
                $firstActiveGuest = $activeGuests->first();
                if ($firstActiveGuest) {
                    $resId = $firstActiveGuest->reserve_id;
                    $primaryId = $firstActiveGuest->primary_booking_id ?: $firstActiveGuest->id;
                    $linkedGuests = Booking::where('room_id', $r->id)
                        ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
                        ->where(function ($q) use ($resId, $primaryId) {
                            $q->where('id', $primaryId)
                              ->orWhere('primary_booking_id', $primaryId);
                            if ($resId) {
                                $q->orWhere('reserve_id', $resId);
                            }
                        })
                        ->with(['guest.title', 'guest.nationality', 'guest.idCardType', 'registrationType', 'company'])
                        ->orderByRaw('CASE WHEN primary_booking_id IS NULL THEN 0 ELSE 1 END')
                        ->orderBy('id')
                        ->get();
                    if ($linkedGuests->isNotEmpty()) {
                        $activeGuests = $linkedGuests;
                    }
                }

                $guestsList = [];
                foreach ($activeGuests as $idx => $gModel) {
                    $fullName = ($gModel->title?->name ? $gModel->title->name . ' ' : '') . $gModel->guest_name;
                    $regName = $gModel->registrationType?->name ?? 'New';
                    $compName = $gModel->company?->name ?? $gModel->new_company_name ?? '';

                    $resDateStr = $gModel->reserve_date ? (is_string($gModel->reserve_date) ? date('d M, Y', strtotime($gModel->reserve_date)) : $gModel->reserve_date->format('d M, Y')) : null;
                    $resTimeStr = $gModel->reserve_time ? date('h:i A', strtotime($gModel->reserve_time)) : null;
                    $outDateStr = $gModel->checkout_date ? (is_string($gModel->checkout_date) ? date('d M, Y', strtotime($gModel->checkout_date)) : $gModel->checkout_date->format('d M, Y')) : null;
                    $outTimeStr = $gModel->checkout_time ? date('h:i A', strtotime($gModel->checkout_time)) : null;

                    $checkinDisplay = $resDateStr ? ($resDateStr . ($resTimeStr ? ' • ' . $resTimeStr : '')) : null;
                    $checkoutDisplay = $outDateStr ? ($outDateStr . ($outTimeStr ? ' • ' . $outTimeStr : '')) : null;

                    $billingOwner2 = $gModel->primary_booking_id
                        ? (Booking::find($gModel->primary_booking_id) ?? $gModel)
                        : $gModel;

                    $guestsList[] = [
                        'id' => $gModel->id,
                        'guest_id' => $gModel->guest_id,
                        'name' => $fullName,
                        'raw_name' => $gModel->guest_name,
                        'title' => $gModel->title?->name ?? '',
                        'state' => $gModel->status ?: 'Confirmed',
                        'folio' => $gModel->settle_number ?: $gModel->folio_number ?: ('SET-' . $roomNum . '-100'),
                        'settle_number' => $gModel->settle_number ?: $gModel->folio_number ?: ('SET-' . $roomNum . '-100'),
                        'balance' => (float)$billingOwner2->balance,
                        'mobile' => $gModel->mobile,
                        'email' => $gModel->email,
                        'city' => $gModel->city,
                        'address' => $gModel->guest_address,
                        'id_card_type' => $gModel->idCardType?->name,
                        'id_card_number' => $gModel->id_card_number,
                        'has_privilege_card' => (bool)$gModel->has_privilege_card,
                        'privilege_card_no' => $gModel->privilege_card_no,
                        'reserve_id' => $gModel->reserve_id,
                        'advance' => (float)$billingOwner2->advance_amount,
                        'room_rate' => (float)($gModel->room_rate ?? 0),
                        'total_amount' => (float)$billingOwner2->total_amount,
                        'discount_percentage' => (float)$billingOwner2->discount_percentage,
                        'discount_amount' => (float)$billingOwner2->discount_amount,
                        'gst_type' => $billingOwner2->gst_type ?: 'exclusive',
                        'gst_percentage' => (float)$billingOwner2->gst_percentage,
                        'gst_amount' => (float)$billingOwner2->gst_amount,
                        'payable_amount' => (float)$billingOwner2->payable_amount,
                        'is_primary' => empty($gModel->primary_guest_id) || $idx === 0,
                        'registration_type_id' => $gModel->registration_type_id,
                        'registration_type' => $regName,
                        'company' => $compName,
                        'plan_id' => $gModel->plan_id,
                        'plan_name' => $gModel->plan_name ?: ($gModel->plan?->plan_name ?? ''),
                        'plan_price' => (float)($gModel->plan_price ?? 0),
                        'plan_original_price' => (float)($gModel->plan_original_price ?? ($gModel->plan_price ?? 0)),
                        'plan_discount_amount' => (float)($gModel->plan_discount_amount ?? 0),
                        'reserve_date' => $resDateStr,
                        'reserve_time' => $resTimeStr,
                        'checkout_date' => $outDateStr,
                        'checkout_time' => $outTimeStr,
                        'checkin_display' => $checkinDisplay,
                        'checkout_display' => $checkoutDisplay,
                        'total_nights' => $gModel->total_nights,
                    ];
                }

                $guest = !empty($guestsList) ? $guestsList[0] : null;

                $opName = $latestOp?->operationalStatus?->name ?? '';
                $hkName = $latestHk?->housekeepingStatus?->name ?? '';

                $roomAmenitiesNames = [];
                if (is_array($r->amenities)) {
                    foreach ($r->amenities as $amnId) {
                        if (isset($amenityMap[$amnId])) {
                            $roomAmenitiesNames[] = $amenityMap[$amnId];
                        } elseif (is_string($amnId)) {
                            $roomAmenitiesNames[] = $amnId;
                        }
                    }
                }

                $guestState = $guest['state'] ?? 'Occupied';

                $rackRooms[] = [
                    'id' => $r->id,
                    'room' => $roomNum,
                    'floor_id' => $r->floor_id ?? ($r->floorRelation?->id),
                    'floor' => (string)$floor,
                    'floor_name' => $r->floorRelation?->name ?? ('Floor ' . $floor),
                    'category_id' => $r->category_id ?? ($r->categoryRelation?->id),
                    'category' => $r->categoryRelation?->name ?? $r->category ?? 'Deluxe',
                    'plan_id' => $r->plan_id,
                    'plan_name' => $r->planRelation?->plan_name,
                    'plan_price' => (float)($r->planRelation?->price ?? 0),
                    'type' => $type,
                    'cleaning' => 'Cleaned',
                    'status' => 'occupied',
                    'guest_status' => $guestState,
                    'operational_status_id' => $latestOp?->operational_status_id,
                    'operational_status' => $opName ?: 'Active In-Service',
                    'housekeeping_status_id' => $latestHk?->housekeeping_status_id,
                    'housekeeping_status' => $hkName ?: 'Cleaned & Inspected',
                    'rate' => $rate,
                    'guest' => $guest,
                    'guests' => $guestsList,
                    'registration_type' => $guest ? ($guest['registration_type'] ?? 'New') : null,
                    'registration_type_id' => $guest ? ($guest['registration_type_id'] ?? null) : null,
                    'company' => $guest ? ($guest['company'] ?? null) : null,
                    'checkin_display' => $guest ? ($guest['checkin_display'] ?? null) : null,
                    'checkout_display' => $guest ? ($guest['checkout_display'] ?? null) : null,
                    'reserve_date' => $guest ? ($guest['reserve_date'] ?? null) : null,
                    'reserve_time' => $guest ? ($guest['reserve_time'] ?? null) : null,
                    'checkout_date' => $guest ? ($guest['checkout_date'] ?? null) : null,
                    'checkout_time' => $guest ? ($guest['checkout_time'] ?? null) : null,
                    'total_nights' => $guest ? ($guest['total_nights'] ?? null) : null,
                    'bedding' => $r->beddingConfigRelation?->name ?? $r->bedding_config ?? 'King Size Master (72x78)',
                    'bedding_id' => $r->bedding_config_id,
                    'max_adults' => (int)($r->beddingConfigRelation?->max_adults ?? 2),
                    'max_children' => (int)($r->beddingConfigRelation?->max_children ?? 1),
                    'max_pax' => (int)($r->beddingConfigRelation?->max_total ?? 3),
                    'amenity_ids' => is_array($r->amenities) ? array_map('strval', $r->amenities) : [],
                    'amenities' => $roomAmenitiesNames,
                ];
            }
        }

        // Stats for Reserve Page
        $totalBooked = count($rackRooms);
        $checkedInCount = count(array_filter($rackRooms, fn($rm) => strtolower($rm['guest_status'] ?? '') === 'checked in'));
        $stayOverCount = count(array_filter($rackRooms, fn($rm) => strtolower($rm['guest_status'] ?? '') === 'stay over'));
        $confirmedCount = count(array_filter($rackRooms, fn($rm) => strtolower($rm['guest_status'] ?? '') === 'confirmed'));
        $arrivedCount = count(array_filter($rackRooms, fn($rm) => strtolower($rm['guest_status'] ?? '') === 'arrived'));

        $totalPax = 0;
        foreach ($rackRooms as $rm) {
            $totalPax += !empty($rm['guest']) ? 2 : 1;
        }

        $stats = [
            'total_booked' => $totalBooked,
            'total_rooms' => $totalRoomsCount,
            'checked_in' => $checkedInCount,
            'stay_over' => $stayOverCount,
            'confirmed' => $confirmedCount,
            'arrived' => $arrivedCount,
            'total_pax' => $totalPax,
            'expected_arrival' => Booking::whereDate('reserve_date', '>=', $fromDate)->whereDate('reserve_date', '<=', $toDate)->where('status', 'Confirmed')->count(),
            'expected_departure' => Booking::whereDate('checkout_date', '>=', $fromDate)->whereDate('checkout_date', '<=', $toDate)->whereIn('status', ['Stay Over', 'Arrived', 'Checked In', 'Settlement Done'])->count(),
            'occupancy_percentage' => $totalRoomsCount > 0 ? round(($totalBooked / $totalRoomsCount) * 100, 1) : 0,
            'percentages' => [
                'checked_in' => $totalBooked > 0 ? round(($checkedInCount / $totalBooked) * 100, 1) : 0,
                'stay_over' => $totalBooked > 0 ? round(($stayOverCount / $totalBooked) * 100, 1) : 0,
                'confirmed' => $totalBooked > 0 ? round(($confirmedCount / $totalBooked) * 100, 1) : 0,
                'arrived' => $totalBooked > 0 ? round(($arrivedCount / $totalBooked) * 100, 1) : 0,
            ],
        ];

        $selectedStatus = strtolower($request->query('status', 'all'));
        $selectedType = strtoupper($request->query('type', 'ALL'));
        $selectedFloor = $request->query('floor', 'ALL');
        $selectedBedding = $request->query('bedding', 'ALL');
        $selectedPax = $request->query('pax', 'ALL');
        $selectedAmenity = $request->query('amenity', 'ALL');
        $searchQuery = trim($request->query('search', ''));

        // Apply filters
        $filteredRooms = array_filter($rackRooms, function($rm) use ($selectedStatus, $selectedType, $selectedFloor, $selectedBedding, $selectedPax, $selectedAmenity, $searchQuery) {
            // Status Filter (checked in, stay over, confirmed, arrived)
            if ($selectedStatus !== 'all' && $selectedStatus !== '') {
                $rmStatus = strtolower($rm['guest_status'] ?? '');
                if ($rmStatus !== $selectedStatus) {
                    return false;
                }
            }

            // Type Filter
            if ($selectedType !== 'ALL' && $selectedType !== '') {
                $rmType = strtoupper($rm['type']);
                $rmCat = strtoupper($rm['category']);
                if ($rmType !== $selectedType && $rmCat !== $selectedType && strval($rm['category_id']) !== strval($selectedType)) {
                    return false;
                }
            }

            // Floor Filter
            if ($selectedFloor !== 'ALL' && $selectedFloor !== '') {
                if (strval($rm['floor']) !== strval($selectedFloor) && strval($rm['floor_id']) !== strval($selectedFloor)) {
                    return false;
                }
            }

            // Bedding Filter
            if ($selectedBedding !== 'ALL' && $selectedBedding !== '') {
                if (strval($rm['bedding_id']) !== strval($selectedBedding) && stripos($rm['bedding'], $selectedBedding) === false) {
                    return false;
                }
            }

            // Pax Filter
            if ($selectedPax !== 'ALL' && $selectedPax !== '') {
                if (str_ends_with($selectedPax, '+')) {
                    $minPax = (int)$selectedPax;
                    if ($rm['max_pax'] < $minPax) {
                        return false;
                    }
                } else {
                    if (strval($rm['max_pax']) !== strval($selectedPax)) {
                        return false;
                    }
                }
            }

            // Amenity Filter
            if ($selectedAmenity !== 'ALL' && $selectedAmenity !== '') {
                $hasAmenity = false;
                if (in_array(strval($selectedAmenity), $rm['amenity_ids'] ?? [], true)) {
                    $hasAmenity = true;
                } else {
                    foreach ($rm['amenities'] as $aName) {
                        if (stripos($aName, $selectedAmenity) !== false || strval($selectedAmenity) === strval($aName)) {
                            $hasAmenity = true;
                            break;
                        }
                    }
                }
                if (!$hasAmenity) {
                    return false;
                }
            }

            // Search Query
            if ($searchQuery !== '') {
                $q = strtolower($searchQuery);
                $matchRoom = str_contains(strtolower($rm['room']), $q);
                $matchType = str_contains(strtolower($rm['type']), $q) || str_contains(strtolower($rm['category']), $q);
                $matchGuest = !empty($rm['guest']['name']) && str_contains(strtolower($rm['guest']['name']), $q);
                $matchBedding = str_contains(strtolower($rm['bedding']), $q);
                $matchFolio = !empty($rm['guest']['folio']) && str_contains(strtolower($rm['guest']['folio']), $q);
                $matchReserveId = !empty($rm['guest']['reserve_id']) && str_contains(strtolower($rm['guest']['reserve_id']), $q);

                if (!$matchRoom && !$matchType && !$matchGuest && !$matchBedding && !$matchFolio && !$matchReserveId) {
                    return false;
                }
            }

            return true;
        });

        $rackRooms = array_values($filteredRooms);
        $gstPercentages = GstPercentage::where('status', 'Active')->orderBy('gst_percentage', 'asc')->get();

        return view('frontoffice.reserve.index', compact(
            'rackRooms',
            'floors',
            'categories',
            'beddingConfigs',
            'amenitiesList',
            'companies',
            'idCardTypes',
            'reservationModes',
            'paymentModes',
            'plans',
            'gstPercentages',
            'registrationTypes',
            'titles',
            'nationalities',
            'housekeepingStates',
            'operationalStatuses',
            'stats',
            'nextReserveId',
            'selectedStatus',
            'selectedType',
            'selectedFloor',
            'selectedBedding',
            'selectedPax',
            'selectedAmenity',
            'searchQuery',
            'fromDate',
            'toDate',
            'today',
            'isToday',
            'currentShift',
            'shiftIcon',
            'shiftColor'
        ));
    }

    /**
     * Get dynamic next auto-generated reserve ID
     */
    public function getNextReserveId()
    {
        return response()->json([
            'success' => true,
            'reserve_id' => Guest::generateNextReserveId(),
        ]);
    }

    /**
     * Search regular guest profile by phone
     */
    public function searchGuest(Request $request)
    {
        $phone = $request->query('mobile') ?? $request->query('phone');
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'Please provide a valid mobile number'], 422);
        }

        $guest = Guest::where('mobile', 'like', "%{$phone}%")
            ->with(['title', 'nationality', 'idCardType'])
            ->latest('id')
            ->first();

        if ($guest) {
            return response()->json([
                'success' => true,
                'guest' => [
                    'name' => $guest->guest_name,
                    'title_id' => $guest->title_id,
                    'address' => $guest->guest_address,
                    'city' => $guest->city,
                    'mobile' => $guest->mobile,
                    'email' => $guest->email,
                    'nationality_id' => $guest->nationality_id,
                    'id_card_type_id' => $guest->id_card_type_id,
                    'id_card_number' => $guest->id_card_number,
                    'has_privilege_card' => (bool)$guest->has_privilege_card,
                    'privilege_card_no' => $guest->privilege_card_no,
                ]
            ]);
        }

        return response()->json(['success' => false, 'message' => 'No prior profile found for this mobile number.']);
    }

    /**
     * Look up active Privilege Card by privilege_number or guest mobile
     */
    public function lookupPrivilege(Request $request)
    {
        $code = trim($request->input('privilege_number', $request->input('code', '')));
        $phone = trim($request->input('mobile', $request->input('phone', '')));

        $query = \App\Models\PrivilegeMember::where('status', 'Active');

        if ($code) {
            $cleanCodePhone = preg_replace('/[^0-9]/', '', $code);
            $query->where(function ($q) use ($code, $cleanCodePhone) {
                $q->where('privilege_number', $code)
                  ->orWhere('guest_phone', $code);
                if (strlen($cleanCodePhone) >= 7) {
                    $q->orWhere('guest_phone', 'like', "%{$cleanCodePhone}%");
                }
            });
        } elseif ($phone) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            $query->where(function ($q) use ($phone, $cleanPhone) {
                $q->where('guest_phone', $phone);
                if (strlen($cleanPhone) >= 7) {
                    $q->orWhere('guest_phone', 'like', "%{$cleanPhone}%");
                }
            });
        } else {
            return response()->json(['success' => false, 'message' => 'Please provide a privilege number or phone.'], 422);
        }

        $member = $query->with('guest')->latest('id')->first();

        if ($member) {
            $memberData = [
                'id' => $member->id,
                'privilege_number' => $member->privilege_number,
                'guest_name' => $member->guest_name,
                'guest_phone' => $member->guest_phone,
                'room_discount_type' => $member->room_discount_type,
                'room_discount_value' => (float)$member->room_discount_value,
                'food_discount_type' => $member->food_discount_type,
                'food_discount_value' => (float)$member->food_discount_value,
                'status' => $member->status,
            ];
            return response()->json([
                'success' => true,
                'data' => $memberData,
                'member' => $memberData,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Privilege Card not found or inactive.']);
    }

    /**
     * Check real-time room availability & conflict for given dates and suggest matching alternative rooms
     */
    public function checkRoomAvailability(Request $request)
    {
        $roomId = $request->query('room_id');
        $checkIn = $request->query('checkin_date');
        $checkOut = $request->query('checkout_date');

        if (empty($checkIn) || empty($checkOut)) {
            return response()->json(['available' => true]);
        }

        try {
            $checkInDate = \Carbon\Carbon::parse($checkIn)->toDateString();
            $checkOutDate = \Carbon\Carbon::parse($checkOut)->toDateString();
        } catch (\Exception $e) {
            return response()->json(['available' => true]);
        }

        if ($checkInDate >= $checkOutDate) {
            $checkOutDate = \Carbon\Carbon::parse($checkInDate)->addDay()->toDateString();
        }

        // Find conflicting bookings across all rooms for this date window
        $conflictingGuests = Booking::whereNotNull('room_id')
            ->whereIn('status', ['Confirmed', 'Checked In', 'Arrived', 'Stay Over'])
            ->where(function ($q) use ($checkInDate, $checkOutDate) {
                $q->whereDate('reserve_date', '<', $checkOutDate)
                  ->where(function ($sub) use ($checkInDate) {
                      $sub->whereDate('checkout_date', '>', $checkInDate)
                          ->orWhereNull('checkout_date');
                  });
            })
            ->with(['room', 'guest.title'])
            ->get();

        $conflictingRoomIds = $conflictingGuests->pluck('room_id')->unique()->toArray();

        // Check if the selected room is in conflict
        $isConflict = false;
        $targetConflict = null;
        $targetRoom = null;

        if (!empty($roomId)) {
            $targetRoom = Room::where('id', $roomId)->orWhere('room_number', (string)$roomId)->first();
            if ($targetRoom) {
                $targetConflict = $conflictingGuests->firstWhere('room_id', $targetRoom->id);
                if ($targetConflict) {
                    $isConflict = true;
                }
            }
        }

        // Get available alternative rooms (rooms without conflict for this date window)
        $availableRoomsQuery = Room::with(['categoryRelation', 'floorRelation', 'beddingConfigRelation'])
            ->where('status', 'Active')
            ->whereNotIn('id', $conflictingRoomIds);

        // If a specific room category was selected, prioritize same category first
        if ($targetRoom && $targetRoom->category_id) {
            $catId = (int)$targetRoom->category_id;
            $availableRoomsQuery->orderByRaw("CASE WHEN category_id = {$catId} THEN 1 ELSE 2 END");
        }

        $availableRooms = $availableRoomsQuery
            ->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'room' => (string)$r->room_number,
                    'category' => $r->categoryRelation?->name ?? 'Deluxe',
                    'category_id' => $r->category_id ?? ($r->categoryRelation?->id),
                    'floor' => (string)($r->floorRelation?->floor ?? '1'),
                    'floor_id' => $r->floor_id ?? ($r->floorRelation?->id),
                    'rate' => (float)($r->rate > 0 ? $r->rate : 4500),
                    'bedding' => $r->beddingConfigRelation?->name ?? $r->bedding_config ?? 'King Size Master (72x78)',
                    'max_adults' => (int)($r->beddingConfigRelation?->max_adults ?? 2),
                    'max_children' => (int)($r->beddingConfigRelation?->max_children ?? 1),
                    'max_pax' => (int)($r->beddingConfigRelation?->max_total ?? 3),
                ];
            });

        // Query unassigned confirmed/active arrival room holds for this stay window
        $unassignedArrivalsCount = Booking::getHeldUnassignedSlotsForDates($checkInDate, $checkOutDate);

        $freeSaleCount = max(0, $availableRooms->count() - $unassignedArrivalsCount);

        if ($isConflict && $targetConflict) {
            $cInStr = $targetConflict->reserve_date ? \Carbon\Carbon::parse($targetConflict->reserve_date)->format('d M Y') : $checkInDate;
            $cOutStr = $targetConflict->checkout_date ? \Carbon\Carbon::parse($targetConflict->checkout_date)->format('d M Y') : $checkOutDate;
            $guestTitle = $targetConflict->title?->name ? $targetConflict->title->name . ' ' : '';
            $guestName = $guestTitle . ($targetConflict->guest_name ?? 'Another Guest');

            return response()->json([
                'available' => false,
                'room' => $targetRoom ? (string)$targetRoom->room_number : (string)$roomId,
                'conflict' => [
                    'guest_name' => $guestName,
                    'reserve_id' => $targetConflict->reserve_id ?: ('RES-' . $targetConflict->id),
                    'checkin_date' => $cInStr,
                    'checkout_date' => $cOutStr,
                    'status' => $targetConflict->status ?? 'Booked',
                ],
                'message' => "Room #{$targetRoom->room_number} is already booked from {$cInStr} to {$cOutStr} by {$guestName}.",
                'unassigned_arrivals_count' => $unassignedArrivalsCount,
                'free_sale_count' => $freeSaleCount,
                'available_rooms' => $availableRooms,
                'available_count' => $freeSaleCount,
            ]);
        }

        // Inventory Protection: If all remaining vacant rooms are held for unassigned arrivals
        if ($freeSaleCount === 0 && $unassignedArrivalsCount > 0) {
            return response()->json([
                'available' => false,
                'arrival_hold' => true,
                'room' => $targetRoom ? (string)$targetRoom->room_number : (string)$roomId,
                'unassigned_arrivals_count' => $unassignedArrivalsCount,
                'free_sale_count' => 0,
                'message' => "All remaining vacant rooms ({$availableRooms->count()}) are held for {$unassignedArrivalsCount} confirmed arrival(s) arriving on these dates. No additional walk-in rooms can be booked until arrivals are assigned or cancelled.",
                'available_rooms' => $availableRooms,
                'available_count' => 0,
            ]);
        }

        return response()->json([
            'available' => true,
            'message' => 'Room is available for the selected dates.',
            'unassigned_arrivals_count' => $unassignedArrivalsCount,
            'free_sale_count' => $freeSaleCount,
            'available_rooms' => $availableRooms,
            'available_count' => $freeSaleCount,
        ]);
    }

    /**
     * Store new check-in / reservation dynamically into guests table
     */
    public function storeReservation(Request $request)
    {
        DB::beginTransaction();
        try {
            // Auto generate reserve_id if not provided or to ensure strict sequence
            $reserveId = Booking::generateNextReserveId();

            $registrationTypeId = $request->input('registration_type_id') ?? $request->input('res_type');
            if ($registrationTypeId && is_numeric($registrationTypeId)) {
                $registrationTypeId = (int)$registrationTypeId;
            } elseif ($registrationTypeId && is_string($registrationTypeId)) {
                $foundReg = RegistrationType::where('name', 'like', "%{$registrationTypeId}%")->first();
                $registrationTypeId = $foundReg?->id;
            } else {
                $defaultReg = RegistrationType::where('name', 'like', '%New%')->first() ?? RegistrationType::first();
                $registrationTypeId = $defaultReg?->id;
            }
            if ($registrationTypeId && !RegistrationType::where('id', $registrationTypeId)->exists()) {
                $registrationTypeId = null;
            }

            $isCompanyRegistration = false;
            if ($registrationTypeId) {
                $regObj = RegistrationType::find($registrationTypeId);
                if ($regObj && (stripos($regObj->name, 'company') !== false || stripos($regObj->name, 'corporate') !== false)) {
                    $isCompanyRegistration = true;
                }
            }
            if (!$isCompanyRegistration && (strtolower($request->input('res_type', '')) === 'company' || $request->filled('company_id'))) {
                $isCompanyRegistration = true;
            }

            $companyId = $request->input('company_id');
            if ($companyId === 'new' || ($request->filled('new_company_name') && !$companyId)) {
                $newComp = Company::create([
                    'name' => $request->input('new_company_name'),
                    'address' => $request->input('new_company_address'),
                    'gstin' => $request->input('new_company_gstin'),
                    'phone' => $request->input('new_company_phone'),
                    'discount_type' => $request->input('new_company_discount_type', 'percentage'),
                    'discount_value' => (float)$request->input('new_company_discount_value', 0),
                    'food_discount' => $request->input('new_company_food_discount', $request->input('food_discount', 'percentage')),
                    'food_value' => (float)$request->input('new_company_food_value', $request->input('food_value', 0)),
                    'status' => 'Active',
                ]);
                $companyId = $newComp->id;
            } elseif (!is_numeric($companyId) || !Company::where('id', $companyId)->exists()) {
                $companyId = null;
            }

            $reservationModeId = $request->input('reservation_mode_id');
            $reservationModeId = ($reservationModeId && is_numeric($reservationModeId) && ReservationMode::where('id', $reservationModeId)->exists()) ? (int)$reservationModeId : null;

            $paymentModeId = $request->input('payment_mode_id');
            $paymentModeId = ($paymentModeId && is_numeric($paymentModeId) && PaymentMode::where('id', $paymentModeId)->exists()) ? (int)$paymentModeId : null;

            $planId = $request->input('plan_id');
            $planId = ($planId && is_numeric($planId) && Plan::where('id', $planId)->exists()) ? (int)$planId : null;

            $advanceAmount = (float)($request->input('advance_amount', 0));
            $paymentRemarks = $request->input('payment_remarks');
            $reserveDate = $request->input('reserve_date', date('Y-m-d'));
            $reserveTime = $request->input('reserve_time', date('H:i'));
            $checkoutDate = $request->input('checkout_date', date('Y-m-d', strtotime('+1 day')));
            $checkoutTime = $request->input('checkout_time', '11:00');

            $requestedGuests = max(1, (int)$request->input('requested_guests', 1));
            $requestedChildren = max(0, (int)$request->input('requested_children', 0));
            $requestedRooms = max(1, (int)$request->input('requested_rooms', 1));
            $bookingMode = strtolower(trim((string)$request->input('booking_mode', '')));
            $preSelectedRoomIds = collect($request->input('selected_room_ids', []))
                ->filter(fn($rid) => !empty($rid) && is_numeric($rid))
                ->map(fn($rid) => (int)$rid)
                ->unique()
                ->values()
                ->all();

            // Check if guests data is passed as array or flat inputs
            $rawGuests = $request->input('guests');
            if (!is_array($rawGuests) || empty($rawGuests)) {
                $rawGuests = [
                    [
                        'title_id' => $request->input('title_id'),
                        'guest_name' => $request->input('guest_name'),
                        'guest_address' => $request->input('guest_address'),
                        'nationality_id' => $request->input('nationality_id'),
                        'city' => $request->input('city'),
                        'mobile' => $request->input('mobile'),
                        'email' => $request->input('email'),
                        'has_privilege_card' => $request->has('has_privilege_card') || $request->has('chk_privilege'),
                        'privilege_card_no' => $request->input('privilege_card_no'),
                        'room_id' => $request->filled('room_id') ? $request->input('room_id') : ($preSelectedRoomIds[0] ?? null),
                        'id_card_type_id' => $request->input('id_card_type_id'),
                        'id_card_number' => $request->input('id_card_number'),
                    ]
                ];
            } else {
                // Attach any pre-selected room IDs onto guest rows if not already set on rows
                $alreadyAssignedCount = collect($rawGuests)->filter(fn($g) => !empty($g['room_id']))->count();
                if ($alreadyAssignedCount === 0 && !empty($preSelectedRoomIds)) {
                    $rawGuests[0]['room_id'] = $preSelectedRoomIds[0];
                    for ($ri = 1; $ri < count($preSelectedRoomIds); $ri++) {
                        if (isset($rawGuests[$ri])) {
                            $rawGuests[$ri]['room_id'] = $preSelectedRoomIds[$ri];
                        } else {
                            $rRoomObj = Room::find($preSelectedRoomIds[$ri]);
                            $rawGuests[] = array_merge($rawGuests[0], [
                                'room_id' => $preSelectedRoomIds[$ri],
                                'custom_room_rate' => $rRoomObj ? (float)($rRoomObj->rate > 0 ? $rRoomObj->rate : 4500) : null,
                                '_is_preassigned_room_slot' => true,
                            ]);
                        }
                    }
                }
            }

            $requestedGuests = max($requestedGuests, count(array_filter($rawGuests, fn($g) => empty($g['_is_preassigned_room_slot']))));

            // Date-based automatic status rule:
            // Today's date checkin => 'Checked In' (unless explicitly booked from Arrivals tab -> keep 'Confirmed' until guest check-in)
            // Future date checkin => 'Confirmed'
            $todayDate = now()->toDateString();
            $reserveDateOnly = \Carbon\Carbon::parse($reserveDate)->toDateString();
            $autoStatus = ($bookingMode === 'arrival')
                ? 'Confirmed'
                : (($reserveDateOnly <= $todayDate) ? 'Checked In' : 'Confirmed');

            // If no room is assigned, reservation cannot be Checked In; must be Confirmed
            $assignedRoomIdsRequested = collect($rawGuests)->pluck('room_id')->filter()->unique()->values()->all();
            if (empty($assignedRoomIdsRequested) && $request->filled('room_id')) {
                $assignedRoomIdsRequested = [$request->input('room_id')];
            }
            $assignedRoomCount = count($assignedRoomIdsRequested);
            if ($assignedRoomCount === 0) {
                $autoStatus = 'Confirmed';
            }

            $requestedRooms = max($requestedRooms, $assignedRoomCount);

            // Inventory Protection Check against free-sale available rooms (including held arrival slots)
            $inv = Booking::getInventoryForDates($reserveDateOnly, $checkoutDate);
            $freeSaleAvailable = $inv['available_for_new_booking'];
            $heldArrivalsSlots = $inv['held_unassigned_slots'];
            $vacantRoomsCount = $inv['physically_vacant_count'];
            $totalActiveRoomsCount = $inv['total_active_rooms'];

            if ($requestedRooms > $freeSaleAvailable) {
                DB::rollBack();
                $availMsg = $freeSaleAvailable > 0
                    ? "Only {$freeSaleAvailable} room(s) available for these dates. You requested {$requestedRooms} room(s) — maximum you can take is {$freeSaleAvailable} room(s)."
                    : "No rooms available for these dates (all {$totalActiveRoomsCount} rooms are booked or held for {$heldArrivalsSlots} confirmed arrival room(s)). Maximum you can take is 0 room(s).";
                return response()->json([
                    'success' => false,
                    'message' => $availMsg,
                    'error' => $availMsg,
                    'available_count' => $freeSaleAvailable,
                ], 422);
            }

            // Calculate stay duration (nights)
            $dIn = new \DateTime($reserveDate);
            $dOut = new \DateTime($checkoutDate);
            $diffNights = (int)$dIn->diff($dOut)->format('%r%a');
            $totalNights = max(1, $diffNights);

            // Discount calculation for reservation (Supports % or Solid Amount across all registration types)
            $discountType = $request->input('discount_type', 'percentage');
            $reqDiscountPct = (float)$request->input('discount_percentage', 0);
            $reqDiscountAmt = (float)$request->input('discount_amount', 0);

            // GST configuration (Inclusive vs Exclusive, dynamic GST percentage)
            $gstType = $request->input('gst_type', 'exclusive');
            $gstPercentageId = $request->input('gst_percentage_id');
            $gstPercentageModel = ($gstPercentageId && is_numeric($gstPercentageId)) ? GstPercentage::find($gstPercentageId) : null;
            $gstPercentage = $gstPercentageModel ? (float)$gstPercentageModel->gst_percentage : (float)($request->input('gst_percentage', 0));

            $companyModel = $companyId ? Company::find($companyId) : null;
            if ($reqDiscountAmt <= 0 && $reqDiscountPct <= 0 && $companyModel && (float)$companyModel->discount_value > 0) {
                $discountType = $companyModel->discount_type ?? 'percentage';
                if ($discountType === 'amount') {
                    $reqDiscountAmt = (float)$companyModel->discount_value;
                } else {
                    $reqDiscountPct = (float)$companyModel->discount_value;
                }
            }

            $bookingFoodDiscount = $request->input('food_discount', 'percentage');
            $bookingFoodValue = $request->filled('food_value') ? (float)$request->input('food_value') : 0.0;
            if ($companyModel && $bookingFoodValue <= 0 && (float)($companyModel->food_value ?? 0) > 0) {
                $bookingFoodDiscount = $companyModel->food_discount ?? 'percentage';
                $bookingFoodValue = (float)($companyModel->food_value ?? 0);
            }

            $primaryBooking = null;
            $savedGuests = [];
            $createdBookingIds = [];

            // Captured overall reservation totals from client if present
            $reqTotalAmount = $request->filled('total_amount') ? (float)$request->input('total_amount') : null;
            $reqPayableAmount = $request->filled('payable_amount') ? (float)$request->input('payable_amount') : null;
            $reqAdvanceAmount = (float)($request->input('advance_amount', 0));
            $reqGstAmount = $request->filled('gst_amount') ? (float)$request->input('gst_amount') : null;

            foreach ($rawGuests as $idx => $gData) {
                if (empty($gData['guest_name'])) {
                    continue;
                }

                $roomId = !empty($gData['room_id']) ? $gData['room_id'] : null;
                $roomObj = null;
                if ($roomId) {
                    $roomObj = is_numeric($roomId) 
                        ? Room::find($roomId) 
                        : Room::where('room_number', (string)$roomId)->first();
                    $roomId = $roomObj?->id;
                } else {
                    $roomId = null;
                }

                // Verify no double-booking conflict for this room from OTHER reservations
                if ($roomId && $roomObj) {
                    $conflictBooking = Booking::where('room_id', $roomId)
                        ->where('reserve_id', '!=', $reserveId)
                        ->when(!empty($createdBookingIds), function ($q) use ($createdBookingIds) {
                            $q->whereNotIn('id', $createdBookingIds);
                        })
                        ->whereIn('status', ['Confirmed', 'Checked In', 'Arrived', 'Stay Over'])
                        ->where(function ($q) use ($reserveDate, $checkoutDate) {
                            $q->whereDate('reserve_date', '<', $checkoutDate)
                              ->where(function ($sub) use ($reserveDate) {
                                  $sub->whereDate('checkout_date', '>', $reserveDate)
                                      ->orWhereNull('checkout_date');
                              });
                        })
                        ->with(['guest'])
                        ->first();
                    if ($conflictBooking) {
                        DB::rollBack();
                        $cIn = $conflictBooking->reserve_date ? \Carbon\Carbon::parse($conflictBooking->reserve_date)->format('d M Y') : $reserveDate;
                        $cOut = $conflictBooking->checkout_date ? \Carbon\Carbon::parse($conflictBooking->checkout_date)->format('d M Y') : $checkoutDate;
                        $gName = $conflictBooking->guest?->guest_name ?? 'Another guest';
                        $errMsg = "Room #{$roomObj->room_number} is already booked from {$cIn} to {$cOut} by {$gName}. Please choose an alternative room.";
                        return response()->json([
                            'success' => false,
                            'message' => $errMsg,
                            'error' => $errMsg
                        ], 422);
                    }
                }

                // Check if custom editable room rate was provided
                $customRate = null;
                if (isset($gData['custom_room_rate']) && is_numeric($gData['custom_room_rate'])) {
                    $customRate = (float)$gData['custom_room_rate'];
                } elseif (isset($gData['room_rate']) && is_numeric($gData['room_rate'])) {
                    $customRate = (float)$gData['room_rate'];
                } elseif ($idx === 0 && $request->filled('custom_room_rate') && is_numeric($request->input('custom_room_rate'))) {
                    $customRate = (float)$request->input('custom_room_rate');
                } elseif ($idx === 0 && $request->filled('room_rate') && is_numeric($request->input('room_rate'))) {
                    $customRate = (float)$request->input('room_rate');
                }

                if ($customRate !== null && $customRate >= 0) {
                    $roomRate = $customRate;
                } elseif ($roomObj) {
                    $roomRate = (float)($roomObj->rate > 0 ? $roomObj->rate : 4500);
                } else {
                    $roomRate = 0.0;
                }
                $planModel = $planId ? Plan::find($planId) : null;
                $planOriginalPrice = (float)($planModel?->price ?? 0);
                $planPrice = $planOriginalPrice;
                $planDiscountAmt = 0.0;
                $planName = $planModel?->plan_name ?? 'None';

                if ($companyModel && !empty($companyModel->meal_discounts) && is_array($companyModel->meal_discounts)) {
                    foreach ($companyModel->meal_discounts as $md) {
                        $mPlanId = $md['meal_plan_id'] ?? $md['plan_id'] ?? null;
                        if ($mPlanId !== null && (int)$mPlanId === (int)$planId) {
                            $mType = $md['discount_type'] ?? 'percentage';
                            $mVal = (float)($md['discount_value'] ?? 0);
                            if ($mType === 'amount') {
                                $planDiscountAmt = min($planOriginalPrice, $mVal);
                                $planPrice = max(0, $planOriginalPrice - $planDiscountAmt);
                            } else {
                                $planDiscountAmt = round($planOriginalPrice * ($mVal / 100), 2);
                                $planPrice = max(0, $planOriginalPrice - $planDiscountAmt);
                            }
                            break;
                        }
                    }
                }
                $singleRoomTotal = ($roomRate + $planPrice) * $totalNights;

                if ($idx === 0) {
                    // Primary guest booking holds the billing folio for the entire reservation
                    $totalAmount = $reqTotalAmount !== null ? $reqTotalAmount : $singleRoomTotal;
                    if ($discountType === 'amount' && $reqDiscountAmt > 0) {
                        $discountAmount = min($totalAmount, $reqDiscountAmt);
                        $discountPercentage = $totalAmount > 0 ? round(($discountAmount / $totalAmount) * 100, 2) : 0.0;
                    } elseif ($reqDiscountPct > 0) {
                        $discountPercentage = $reqDiscountPct;
                        $discountAmount = round(($totalAmount * $discountPercentage) / 100.0, 2);
                    } else {
                        $discountAmount = 0.0;
                        $discountPercentage = 0.0;
                    }

                    $netAfterDiscount = max(0, round($totalAmount - $discountAmount, 0));
                    if ($gstPercentage > 0) {
                        if ($gstType === 'inclusive') {
                            $payableAmount = round($netAfterDiscount, 0);
                            $gstAmount = round(($payableAmount - ($payableAmount / (1 + ($gstPercentage / 100)))), 2);
                        } else {
                            $gstAmount = round((($netAfterDiscount * $gstPercentage) / 100), 0);
                            $payableAmount = round($netAfterDiscount + $gstAmount, 0);
                        }
                    } else {
                        $gstAmount = 0.00;
                        $payableAmount = round($netAfterDiscount, 0);
                    }

                    if ($reqPayableAmount !== null) {
                        $payableAmount = round($reqPayableAmount, 0);
                    }
                    if ($reqGstAmount !== null) {
                        $gstAmount = round($reqGstAmount, 2);
                    }

                    $calculatedBalance = max(0, round($payableAmount - round($advanceAmount, 0), 0));
                } else {
                    // Secondary guests sharing room or grouped in same reservation have 0 billing balance attached
                    $totalAmount = 0.00;
                    $discountPercentage = 0.0;
                    $discountAmount = 0.00;
                    $gstAmount = 0.00;
                    $payableAmount = 0.00;
                    $calculatedBalance = 0.00;
                }

                $folioNo = Booking::generateSettleNumber($roomObj?->room_number ?? '100');

                $titleId = (!empty($gData['title_id']) && Title::where('id', $gData['title_id'])->exists()) ? (int)$gData['title_id'] : null;
                $nationalityId = (!empty($gData['nationality_id']) && Nationality::where('id', $gData['nationality_id'])->exists()) ? (int)$gData['nationality_id'] : null;
                $rawIdCardTypeId = $gData['id_card_type_id'] ?? ($idx === 0 ? $request->input('id_card_type_id') : null);
                $idCardTypeId = (!empty($rawIdCardTypeId) && IdCardType::where('id', $rawIdCardTypeId)->exists()) ? (int)$rawIdCardTypeId : null;
                $rawIdCardNumber = !empty($gData['id_card_number']) ? $gData['id_card_number'] : ($idx === 0 ? $request->input('id_card_number') : null);

                $hasGst = !empty($gData['has_gst']) || ($idx === 0 && $request->boolean('has_gst')) || ($idx === 0 && $request->has('chk_has_gst'));
                $companyName = !empty($gData['company_name']) ? $gData['company_name'] : ($idx === 0 ? $request->input('company_name') : null);
                $companyAddress = !empty($gData['company_address']) ? $gData['company_address'] : ($idx === 0 ? $request->input('company_address') : null);
                $companyGst = !empty($gData['company_gst']) ? $gData['company_gst'] : ($idx === 0 ? $request->input('company_gst') : null);
                $hasPrivilege = !empty($gData['has_privilege_card']) || ($idx === 0 && $request->has('has_privilege_card')) || ($idx === 0 && $request->has('chk_privilege')) || ($idx === 0 && $request->filled('privilege_card_no'));
                $privilegeCardNo = !empty($gData['privilege_card_no']) ? $gData['privilege_card_no'] : ($idx === 0 ? $request->input('privilege_card_no') : null);

                // 1. Find or create the Guest profile
                $guestFields = [
                    'title_id' => $titleId,
                    'guest_name' => $gData['guest_name'],
                    'guest_address' => $gData['guest_address'] ?? null,
                    'nationality_id' => $nationalityId,
                    'city' => $gData['city'] ?? null,
                    'mobile' => !empty($gData['mobile']) ? trim((string)$gData['mobile']) : null,
                    'email' => !empty($gData['email']) ? trim((string)$gData['email']) : null,
                    'has_privilege_card' => $hasPrivilege,
                    'privilege_card_no' => $privilegeCardNo,
                    'has_gst' => $hasGst,
                    'company_name' => $companyName,
                    'company_address' => $companyAddress,
                    'company_gst' => $companyGst,
                    'id_card_type_id' => $idCardTypeId,
                    'id_card_number' => $rawIdCardNumber,
                    'company_id' => $companyId,
                    'new_company_name' => $request->input('new_company_name'),
                    'new_company_address' => $request->input('new_company_address'),
                    'new_company_gstin' => $request->input('new_company_gstin'),
                    'new_company_phone' => $request->input('new_company_phone'),
                ];

                if (!empty($guestFields['mobile'])) {
                    $guestModel = Guest::where('mobile', $guestFields['mobile'])
                        ->where('guest_name', $guestFields['guest_name'])
                        ->first();
                    if (!$guestModel) {
                        $guestModel = Guest::create($guestFields);
                    } else {
                        if (!empty($guestFields['email'])) $guestModel->email = $guestFields['email'];
                        if (!empty($guestFields['guest_address'])) $guestModel->guest_address = $guestFields['guest_address'];
                        if (!empty($guestFields['city'])) $guestModel->city = $guestFields['city'];
                        if (!empty($guestFields['nationality_id'])) $guestModel->nationality_id = $guestFields['nationality_id'];
                        if (!empty($guestFields['id_card_type_id'])) $guestModel->id_card_type_id = $guestFields['id_card_type_id'];
                        if (!empty($guestFields['id_card_number'])) $guestModel->id_card_number = $guestFields['id_card_number'];
                        if ($hasGst) {
                            $guestModel->has_gst = true;
                            if ($companyName) $guestModel->company_name = $companyName;
                            if ($companyAddress) $guestModel->company_address = $companyAddress;
                            if ($companyGst) $guestModel->company_gst = $companyGst;
                        }
                        if ($hasPrivilege) {
                            $guestModel->has_privilege_card = true;
                            if ($privilegeCardNo) $guestModel->privilege_card_no = $privilegeCardNo;
                        }
                        $guestModel->save();
                    }
                } else {
                    $guestModel = Guest::create($guestFields);
                }

                // Make Privilege: Create/update PrivilegeMember when Make Privilege is checked on non-Privilege tabs
                if ($hasPrivilege && ($request->boolean('make_privilege') || empty($privilegeCardNo))) {
                    if (empty($privilegeCardNo)) {
                        $privilegeCardNo = 'PRV-' . str_pad((string)$guestModel->id, 4, '0', STR_PAD_LEFT);
                        if (\App\Models\PrivilegeMember::where('privilege_number', $privilegeCardNo)->exists()) {
                            $privilegeCardNo = 'PRV-' . rand(1000, 9999) . '-' . $guestModel->id;
                        }
                    }
                    $guestModel->has_privilege_card = true;
                    $guestModel->privilege_card_no = strtoupper($privilegeCardNo);
                    $guestModel->save();

                    \App\Models\PrivilegeMember::updateOrCreate(
                        ['privilege_number' => $guestModel->privilege_card_no],
                        [
                            'guest_id' => $guestModel->id,
                            'guest_name' => $guestModel->guest_name,
                            'guest_phone' => $gData['mobile'] ?? $guestModel->mobile,
                            'room_discount_type' => $request->input('privilege_room_discount_type', 'percentage'),
                            'room_discount_value' => (float)$request->input('privilege_room_discount_value', 0),
                            'food_discount_type' => $request->input('privilege_food_discount_type', 'percentage'),
                            'food_discount_value' => (float)$request->input('privilege_food_discount_value', 0),
                            'status' => 'Active',
                        ]
                    );
                }

                // Attach multiple uploaded KYC documents from scan session
                $attachedDocs = [];
                if (!empty($guestModel->documents) && is_array($guestModel->documents)) {
                    $attachedDocs = $guestModel->documents;
                }

                if (!empty($gData['documents'])) {
                    $parsed = is_string($gData['documents']) ? json_decode($gData['documents'], true) : $gData['documents'];
                    if (is_array($parsed)) {
                        $attachedDocs = array_merge($attachedDocs, $parsed);
                    }
                }

                if ($idx === 0 && $request->filled('uploaded_documents')) {
                    $parsed = is_string($request->input('uploaded_documents')) ? json_decode($request->input('uploaded_documents'), true) : $request->input('uploaded_documents');
                    if (is_array($parsed)) {
                        $attachedDocs = array_merge($attachedDocs, $parsed);
                    }
                }

                if ($idx === 0 && $request->filled('guest_upload_token')) {
                    $uploadSession = GuestUploadSession::where('token', $request->input('guest_upload_token'))->first();
                    if ($uploadSession) {
                        $uploadSession->reserve_id = $reserveId;
                        $uploadSession->guest_name = $guestModel->guest_name ?: $uploadSession->guest_name;
                        $uploadSession->mobile = $guestModel->mobile ?: $uploadSession->mobile;
                        $uploadSession->room_number = $roomObj?->room_number ?: $uploadSession->room_number;
                        $uploadSession->save();
                        if (is_array($uploadSession->documents)) {
                            $attachedDocs = array_merge($attachedDocs, $uploadSession->documents);
                        }
                    }
                }

                if (!empty($attachedDocs)) {
                    $uniqueDocs = [];
                    $seenUrls = [];
                    foreach ($attachedDocs as $d) {
                        if (is_array($d) && !empty($d['url'])) {
                            // Strip any protocol/domain to store clean relative path
                            $cleanUrl = preg_replace('#^https?://[^/]+/#i', '', $d['url']);
                            $d['url'] = ltrim($cleanUrl, '/');
                        }
                        $key = $d['url'] ?? ($d['id'] ?? json_encode($d));
                        if (!isset($seenUrls[$key])) {
                            $seenUrls[$key] = true;
                            $uniqueDocs[] = $d;
                        }
                    }
                    $guestModel->documents = $uniqueDocs;
                    $guestModel->save();
                }

                // 2. Create the Booking record linked with guest_id & room_id
                $bookingModel = Booking::create([
                    'reserve_id' => $reserveId,
                    'settle_number' => $folioNo,
                    'folio_number' => $folioNo,
                    'guest_id' => $guestModel->id,
                    'room_id' => $roomId,
                    'category_id' => !empty($gData['category_id']) ? $gData['category_id'] : ($request->input('category_id') ?: ($roomObj?->category_id)),
                    'registration_type_id' => $registrationTypeId,
                    'reservation_mode_id' => $reservationModeId,
                    'company_id' => $companyId,
                    'has_gst' => $hasGst,
                    'company_name' => $companyName,
                    'company_address' => $companyAddress,
                    'company_gst' => $companyGst,
                    'new_company_name' => $request->input('new_company_name'),
                    'new_company_address' => $request->input('new_company_address'),
                    'new_company_gstin' => $request->input('new_company_gstin'),
                    'new_company_phone' => $request->input('new_company_phone'),
                    'plan_id' => $planId,
                    'plan_name' => $planName,
                    'plan_original_price' => $planOriginalPrice,
                    'plan_price' => $planPrice,
                    'plan_discount_amount' => $planDiscountAmt,
                    'checkin_date' => $reserveDate,
                    'checkin_time' => $reserveTime,
                    'reserve_date' => $reserveDate,
                    'reserve_time' => $reserveTime,
                    'checkout_date' => $checkoutDate,
                    'checkout_time' => $checkoutTime,
                    'total_nights' => $totalNights,
                    'requested_guests' => ($idx === 0) ? $requestedGuests : null,
                    'requested_children' => ($idx === 0) ? $requestedChildren : 0,
                    'requested_rooms' => ($idx === 0) ? $requestedRooms : null,
                    'room_rate' => $roomRate,
                    'total_amount' => $totalAmount,
                    'discount_percentage' => ($idx === 0) ? $discountPercentage : 0.0,
                    'discount_amount' => ($idx === 0) ? $discountAmount : 0.00,
                    'food_discount' => $bookingFoodDiscount,
                    'food_value' => $bookingFoodValue,
                    'gst_type' => ($idx === 0) ? $gstType : 'exclusive',
                    'gst_percentage_id' => ($idx === 0 && $gstPercentageModel) ? $gstPercentageModel->id : null,
                    'gst_percentage' => ($idx === 0) ? $gstPercentage : 0.0,
                    'gst_amount' => ($idx === 0) ? $gstAmount : 0.00,
                    'payable_amount' => ($idx === 0) ? $payableAmount : 0.00,
                    'advance_amount' => ($idx === 0) ? $advanceAmount : 0.00,
                    'balance' => $calculatedBalance,
                    'status' => (!$roomId) ? 'Confirmed' : ((empty($gData['status']) || in_array($gData['status'], ['Confirmed', 'Checked In'])) ? $autoStatus : $gData['status']),
                    'primary_booking_id' => $primaryBooking ? $primaryBooking->id : null,
                    'remarks' => ($idx === 0) ? $paymentRemarks : null,
                ]);

                $createdBookingIds[] = $bookingModel->id;

                // 3. Create Payment record if advance paid
                if ($idx === 0) {
                    $primaryBooking = $bookingModel;

                    // 3b. Store Food Advance for Company registration type if provided
                    $foodAdvanceAmt = (float)$request->input('food_advance_amount', 0);
                    if ($isCompanyRegistration && $foodAdvanceAmt > 0) {
                        FoodAdvance::updateOrCreate(
                            ['booking_id' => $primaryBooking->id],
                            ['advance_amount' => $foodAdvanceAmt]
                        );
                    }

                    // 3c. Store Arrival Extra Services if provided
                    $arrivalServicesInput = $request->input('arraival_services', []);
                    if (is_array($arrivalServicesInput) && count($arrivalServicesInput) > 0) {
                        foreach ($arrivalServicesInput as $srvRow) {
                            $srvId = !empty($srvRow['hotel_service_id']) ? (int)$srvRow['hotel_service_id'] : null;
                            $srvName = trim((string)($srvRow['service_name'] ?? ''));
                            $srvPrice = max(0, (float)($srvRow['price'] ?? 0));
                            $srvQty = max(1, (int)($srvRow['quantity'] ?? 1));
                            if ($srvId && $srvName === '') {
                                $hs = \App\Models\HotelService::find($srvId);
                                if ($hs) {
                                    $srvName = $hs->name;
                                    if ($srvPrice <= 0) $srvPrice = (float)$hs->price;
                                }
                            }
                            if ($srvName !== '') {
                                ArraivalService::create([
                                    'booking_id' => $primaryBooking->id,
                                    'hotel_service_id' => $srvId,
                                    'service_name' => $srvName,
                                    'price' => $srvPrice,
                                    'quantity' => $srvQty,
                                    'total_amount' => round($srvPrice * $srvQty, 2),
                                ]);
                            }
                        }
                    }

                    if ($advanceAmount > 0 || $paymentModeId) {
                        Payment::create([
                            'guest_id' => $guestModel->id,
                            'booking_id' => $bookingModel->id,
                            'payment_mode_id' => $paymentModeId,
                            'amount' => $advanceAmount,
                            'advance_amount' => $advanceAmount,
                            'balance' => $calculatedBalance,
                            'settle_number' => $folioNo,
                            'folio_number' => $folioNo,
                            'payment_remarks' => $paymentRemarks,
                            'payment_date' => $reserveDate,
                            'payment_time' => $reserveTime,
                            'payment_type' => 'Advance',
                            'status' => 'Success',
                        ]);
                    }
                }

                // 4. Create Checkout record if Checked Out
                if (($gData['status'] ?? '') === 'Checked Out') {
                    Checkout::create([
                        'guest_id' => $guestModel->id,
                        'booking_id' => $bookingModel->id,
                        'room_id' => $roomId,
                        'checkout_date' => $checkoutDate,
                        'checkout_time' => $checkoutTime,
                        'actual_checkout_at' => now(),
                        'total_nights' => $totalNights,
                        'room_charges' => $totalAmount,
                        'extra_charges' => 0.00,
                        'late_checkout_charge' => 0.00,
                        'discount_amount' => $discountAmount,
                        'tax_amount' => $gstAmount,
                        'grand_total' => $payableAmount,
                        'paid_amount' => $advanceAmount,
                        'balance_amount' => $calculatedBalance,
                        'status' => 'Completed',
                        'checked_out_by' => auth()->id(),
                        'remarks' => $paymentRemarks,
                    ]);
                }

                $savedGuests[] = $bookingModel;

                // If room is assigned and check-in is today (status Checked In), update housekeeping & operational state
                if ($roomObj && $bookingModel->status === 'Checked In') {
                    $cleanedState = HousekeepingState::where('name', 'like', '%Cleaned%')->first();
                    $activeOp = OperationalStatus::where('name', 'like', '%Active%')->first();

                    if ($cleanedState) {
                        RoomHousekeepingHistory::create([
                            'room_id' => $roomObj->id,
                            'housekeeping_status_id' => $cleanedState->id,
                            'start_time' => now(),
                            'completion_time' => now(),
                            'status' => 'complete',
                        ]);
                    }

                    if ($activeOp) {
                        RoomOperationalHistory::create([
                            'room_id' => $roomObj->id,
                            'operational_status_id' => $activeOp->id,
                        ]);
                    }
                }
            }

            if ($primaryBooking && $assignedRoomCount > 1) {
                Booking::recalculateMultiRoomTotals($primaryBooking);
                $primaryBooking->refresh();
            }

            DB::commit();

            $firstSaved = $savedGuests[0] ?? null;
            $resModule = ($autoStatus === 'Checked In') ? 'checkin' : 'arrivals';
            $resAction = ($autoStatus === 'Checked In')
                ? 'New Check-In (' . count($savedGuests) . ' Guest(s))'
                : 'Created Arrival (' . count($savedGuests) . ' Guest(s))';
            \App\Services\StaffLogService::record($resModule, $resAction, [
                'reference_no' => $reserveId,
                'room_number'  => $firstSaved?->room?->room_number,
                'guest_name'   => $firstSaved?->guest?->guest_name,
                'amount'       => $firstSaved?->advance_amount ?? ($firstSaved?->payable_amount ?? null),
                'details'      => "Status: {$autoStatus} | Guests: " . count($savedGuests),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reservation #' . $reserveId . ' saved successfully with status "' . $autoStatus . '" for ' . count($savedGuests) . ' guest(s)!',
                'status' => $autoStatus,
                'reserve_id' => $reserveId,
                'booking_id' => $savedGuests[0]->id ?? null,
                'next_reserve_id' => Booking::generateNextReserveId(),
                'guests' => $savedGuests,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Reservation store error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Error saving reservation: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update Room Housekeeping & Operational Status dynamically and record history
     */
    public function updateRoomStatus(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'nullable',
            'room_no' => 'nullable',
            'housekeeping_status_id' => 'nullable|exists:housekeeping_states,id',
            'operational_status_id' => 'nullable|exists:operational_statuses,id',
        ]);

        $room = null;
        if (!empty($validated['room_id'])) {
            $room = is_numeric($validated['room_id']) ? Room::find($validated['room_id']) : null;
        }
        if (!$room && !empty($validated['room_no'])) {
            $room = Room::where('room_number', (string)$validated['room_no'])->first();
        }

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Room not found.',
            ], 404);
        }

        DB::beginTransaction();
        try {
            $hkName = '';
            $opName = '';
            $latestHk = null;
            $latestOp = null;

            if (!empty($validated['housekeeping_status_id'])) {
                $hkState = HousekeepingState::find($validated['housekeeping_status_id']);
                if ($hkState) {
                    $hkName = $hkState->name;
                    $isCompletedType = ($hkState->type === 'completed_task' || (bool)preg_match('/clean|sanit|ready|inspect/i', $hkState->name));
                    $latestHk = RoomHousekeepingHistory::create([
                        'room_id' => $room->id,
                        'housekeeping_status_id' => $hkState->id,
                        'start_time' => now(),
                        'completion_time' => ($isCompletedType ? now() : null),
                        'status' => ($isCompletedType ? 'complete' : 'pending'),
                    ]);
                }
            } else {
                $latestHk = $room->housekeepingHistories()->latest('id')->first();
                $hkName = $latestHk?->housekeepingStatus?->name ?? 'Cleaned & Inspected';
            }

            if (!empty($validated['operational_status_id'])) {
                $opState = OperationalStatus::find($validated['operational_status_id']);
                if ($opState) {
                    $opName = $opState->name;
                    $latestOp = RoomOperationalHistory::create([
                        'room_id' => $room->id,
                        'operational_status_id' => $opState->id,
                    ]);
                }
            } else {
                $latestOp = $room->operationalHistories()->latest('id')->first();
                $opName = $latestOp?->operationalStatus?->name ?? 'Active In-Service';
            }

            // Determine calculated rack status for today
            $today = today()->toDateString();
            $hasActiveGuests = Booking::where('room_id', $room->id)
                ->whereDate('reserve_date', '<=', $today)
                ->where(function ($co) use ($today) {
                    $co->whereDate('checkout_date', '>=', $today)
                       ->orWhereNull('checkout_date');
                })
                ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
                ->exists();

            $isOpBlocked = (bool)preg_match('/block|blok|maintenance|order/i', $opName);
            $isCleanHk = (bool)preg_match('/clean|sanit|ready|inspect/i', $hkName) && stripos($hkName, 'Dirty') === false;
            $isDirtyHk = stripos($hkName, 'Dirty') !== false || ($latestHk && $latestHk->status === 'pending' && !$isCleanHk);

            if ($isOpBlocked) {
                $calculatedStatus = 'blocked';
                $cleaningText = 'Blocked';
            } elseif ($hasActiveGuests) {
                $calculatedStatus = 'occupied';
                $cleaningText = $isDirtyHk ? 'Dirty' : 'Cleaned';
            } elseif ($isDirtyHk) {
                $calculatedStatus = 'dirty';
                $cleaningText = 'Dirty';
            } else {
                $calculatedStatus = 'available';
                $cleaningText = 'Cleaned';
            }

            // Sync room model status (Active vs Inactive)
            if ($calculatedStatus === 'blocked') {
                $room->status = 'Inactive';
            } else {
                $room->status = 'Active';
            }
            $room->save();

            DB::commit();

            $currentHkId = !empty($validated['housekeeping_status_id']) ? $validated['housekeeping_status_id'] : ($latestHk?->housekeeping_status_id ?? null);
            $currentOpId = !empty($validated['operational_status_id']) ? $validated['operational_status_id'] : ($latestOp?->operational_status_id ?? null);

            return response()->json([
                'success' => true,
                'message' => "Room #{$room->room_number} status updated successfully!",
                'room' => [
                    'id' => $room->id,
                    'room' => (string)$room->room_number,
                    'status' => $calculatedStatus,
                    'cleaning' => $cleaningText,
                    'housekeeping_status_id' => $currentHkId,
                    'housekeeping_status' => $hkName,
                    'operational_status_id' => $currentOpId,
                    'operational_status' => $opName,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating room status: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Add an additional guest to an already occupied room / active booking.
     */
    public function addGuestToOccupiedRoom(Request $request)
    {
        $guestsInput = $request->input('guests');
        if (is_array($guestsInput) && count($guestsInput) > 0) {
            $request->validate([
                'guests' => 'required|array|min:1',
                'guests.*.guest_name' => 'required|string|max:255',
            ]);
            $guestRows = $guestsInput;
        } else {
            $request->validate([
                'guest_name' => 'required|string|max:255',
            ]);
            $guestRows = [$request->all()];
        }
        $request->validate([
            'room_rate' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            $roomId = $request->input('room_id');
            $roomNo = $request->input('room_no');
            $bookingId = $request->input('booking_id');

            // 1. Locate the Room
            $room = null;
            if ($roomId && is_numeric($roomId)) {
                $room = Room::find($roomId);
            }
            if (!$room && $roomNo) {
                $room = Room::where('room_number', (string)$roomNo)->first();
            }

            // 2. Locate the Active/Primary Booking
            $activeBooking = null;
            if ($bookingId && is_numeric($bookingId)) {
                $activeBooking = Booking::find($bookingId);
            }
            if (!$activeBooking && $room) {
                $activeBooking = Booking::where('room_id', $room->id)
                    ->whereIn('status', ['Checked In', 'Stay Over', 'Arrived', 'Confirmed', 'Settlement Done'])
                    ->orderByRaw("CASE WHEN status = 'Checked In' THEN 1 WHEN status = 'Stay Over' THEN 2 WHEN status = 'Arrived' THEN 3 WHEN status = 'Confirmed' THEN 4 ELSE 5 END")
                    ->latest('id')
                    ->first();
            }

            if (!$activeBooking) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No active reservation or booking found for this room.',
                ], 404);
            }

            // If activeBooking is a secondary booking, resolve its primary booking
            $primaryBooking = $activeBooking->primary_booking_id
                ? (Booking::find($activeBooking->primary_booking_id) ?? $activeBooking)
                : $activeBooking;

            // If room wasn't directly found, use the booking's room
            if (!$room && $activeBooking->room_id) {
                $room = Room::find($activeBooking->room_id);
            }

            $previousRate = (float) ($primaryBooking->room_rate > 0 ? $primaryBooking->room_rate : ($room?->rate ?? 0));

            // 3-5. Loop over guestRows and create each additional guest + booking
            $createdBookings = [];
            $folioNo = $primaryBooking->settle_number ?: $primaryBooking->folio_number ?: Booking::generateSettleNumber($room?->room_number ?? '100');

            foreach ($guestRows as $row) {
                $gName = trim((string)($row['guest_name'] ?? ''));
                if ($gName === '') continue;

                $titleId = (!empty($row['title_id']) && Title::where('id', $row['title_id'])->exists())
                    ? (int)$row['title_id']
                    : null;
                $nationalityId = (!empty($row['nationality_id']) && Nationality::where('id', $row['nationality_id'])->exists())
                    ? (int)$row['nationality_id']
                    : null;
                $idCardTypeId = (!empty($row['id_card_type_id']) && IdCardType::where('id', $row['id_card_type_id'])->exists())
                    ? (int)$row['id_card_type_id']
                    : null;

                $guestFields = [
                    'title_id' => $titleId,
                    'guest_name' => $gName,
                    'guest_address' => !empty($row['guest_address']) ? $row['guest_address'] : null,
                    'nationality_id' => $nationalityId,
                    'city' => !empty($row['city']) ? $row['city'] : null,
                    'mobile' => !empty($row['mobile']) ? $row['mobile'] : null,
                    'email' => !empty($row['email']) ? $row['email'] : null,
                    'has_privilege_card' => (bool)($row['has_privilege_card'] ?? false),
                    'privilege_card_no' => !empty($row['privilege_card_no']) ? $row['privilege_card_no'] : null,
                    'id_card_type_id' => $idCardTypeId,
                    'id_card_number' => !empty($row['id_card_number']) ? $row['id_card_number'] : null,
                    'has_gst' => (bool)$primaryBooking->has_gst,
                    'company_name' => $primaryBooking->company_name,
                    'company_gst' => $primaryBooking->company_gst,
                    'company_address' => $primaryBooking->company_address,
                    'company_id' => $primaryBooking->company_id,
                    'new_company_name' => $primaryBooking->new_company_name,
                    'new_company_address' => $primaryBooking->new_company_address,
                    'new_company_gstin' => $primaryBooking->new_company_gstin,
                    'new_company_phone' => $primaryBooking->new_company_phone,
                ];

                $guestModel = null;
                if (!empty($guestFields['mobile'])) {
                    $guestModel = Guest::where('mobile', $guestFields['mobile'])
                        ->where('guest_name', $guestFields['guest_name'])
                        ->first();
                }

                if (!$guestModel) {
                    $guestModel = Guest::create($guestFields);
                } else {
                    $dirty = false;
                    if (empty($guestModel->id_card_number) && !empty($guestFields['id_card_number'])) {
                        $guestModel->id_card_type_id = $idCardTypeId;
                        $guestModel->id_card_number = $guestFields['id_card_number'];
                        $dirty = true;
                    }
                    if (empty($guestModel->guest_address) && !empty($guestFields['guest_address'])) {
                        $guestModel->guest_address = $guestFields['guest_address'];
                        $dirty = true;
                    }
                    if ($dirty) {
                        $guestModel->save();
                    }
                }

                $newBooking = Booking::create([
                    'reserve_id' => $primaryBooking->reserve_id,
                    'settle_number' => $folioNo,
                    'folio_number' => $folioNo,
                    'guest_id' => $guestModel->id,
                    'room_id' => $room?->id ?? $activeBooking->room_id,
                    'registration_type_id' => $primaryBooking->registration_type_id,
                    'reservation_mode_id' => $primaryBooking->reservation_mode_id,
                    'has_gst' => (bool)$primaryBooking->has_gst,
                    'company_name' => $primaryBooking->company_name,
                    'company_gst' => $primaryBooking->company_gst,
                    'company_address' => $primaryBooking->company_address,
                    'company_id' => $primaryBooking->company_id,
                    'new_company_name' => $primaryBooking->new_company_name,
                    'new_company_address' => $primaryBooking->new_company_address,
                    'new_company_gstin' => $primaryBooking->new_company_gstin,
                    'new_company_phone' => $primaryBooking->new_company_phone,
                    'plan_id' => $primaryBooking->plan_id,
                    'plan_name' => $primaryBooking->plan_name,
                    'plan_original_price' => $primaryBooking->plan_original_price,
                    'plan_price' => $primaryBooking->plan_price,
                    'plan_discount_amount' => $primaryBooking->plan_discount_amount,
                    'checkin_date' => $primaryBooking->checkin_date ?? $primaryBooking->reserve_date,
                    'checkin_time' => $primaryBooking->checkin_time ?? $primaryBooking->reserve_time,
                    'reserve_date' => $primaryBooking->reserve_date,
                    'reserve_time' => $primaryBooking->reserve_time,
                    'checkout_date' => $primaryBooking->checkout_date,
                    'checkout_time' => $primaryBooking->checkout_time,
                    'total_nights' => $primaryBooking->total_nights,
                    'room_rate' => 0.00,
                    'total_amount' => 0.00,
                    'discount_percentage' => 0.0,
                    'discount_amount' => 0.00,
                    'gst_type' => 'exclusive',
                    'gst_percentage_id' => null,
                    'gst_percentage' => 0.0,
                    'gst_amount' => 0.00,
                    'payable_amount' => 0.00,
                    'advance_amount' => 0.00,
                    'balance' => 0.00,
                    'status' => in_array($activeBooking->status, ['Checked In', 'Stay Over', 'Arrived', 'Confirmed']) ? $activeBooking->status : 'Checked In',
                    'primary_booking_id' => $primaryBooking->id,
                    'remarks' => 'Additional guest added to Room #' . ($room?->room_number ?? ''),
                ]);

                $createdBookings[] = [
                    'booking_id' => $newBooking->id,
                    'guest_id' => $guestModel->id,
                    'guest_name' => $guestModel->guest_name,
                ];
            }

            $tariffUpdated = null;
            if ($request->filled('room_rate') && is_numeric($request->input('room_rate'))) {
                $requestedRate = round(max(0, (float) $request->input('room_rate')), 2);
                if (abs($requestedRate - $previousRate) >= 0.01) {
                    $guestNamesLabel = collect($createdBookings)->pluck('guest_name')->filter()->implode(', ');
                    $tariffUpdated = BookingTariffSegment::applyRateFromNextDay(
                        $primaryBooking,
                        $requestedRate,
                        $previousRate,
                        now(),
                        $guestNamesLabel ? ('Added Guest: ' . $guestNamesLabel) : 'Added Guest Tariff'
                    );
                }
            }

            if ($primaryBooking) {
                $groupBookingsAfterAdd = Booking::where(function ($q) use ($primaryBooking) {
                    $q->where('id', $primaryBooking->id)
                      ->orWhere('primary_booking_id', $primaryBooking->id);
                })->whereNotIn('status', ['Cancelled', 'No Show'])->get();

                $actualGuestsAfterAdd = $groupBookingsAfterAdd->count();
                if ($actualGuestsAfterAdd > (int) ($primaryBooking->requested_guests ?? 1)) {
                    $primaryBooking->requested_guests = $actualGuestsAfterAdd;
                    $primaryBooking->save();
                }

                $assignedRoomCount = $groupBookingsAfterAdd->pluck('room_id')->filter()->unique()->count();
                if ($assignedRoomCount > 1) {
                    Booking::recalculateMultiRoomTotals($primaryBooking);
                    $primaryBooking->refresh();
                }
            }

            DB::commit();

            $first = $createdBookings[0] ?? null;
            $cnt = count($createdBookings);

            \App\Services\StaffLogService::record('add_guest', "Added {$cnt} Guest(s) to Room #" . ($room?->room_number ?? ''), [
                'reference_no' => $primaryBooking?->reserve_id ?? ($first['booking_id'] ?? null),
                'room_number'  => $room?->room_number ?? null,
                'guest_name'   => $first['guest_name'] ?? null,
                'details'      => "Added {$cnt} guest(s) to occupied room",
            ]);

            return response()->json([
                'success' => true,
                'message' => $cnt > 1
                    ? "{$cnt} guests successfully added to Room #" . ($room?->room_number ?? '') . '!'
                    : 'Guest successfully added to Room #' . ($room?->room_number ?? '') . '!',
                'booking_id' => $first['booking_id'] ?? null,
                'guest_id' => $first['guest_id'] ?? null,
                'guest_name' => $first['guest_name'] ?? null,
                'added_count' => $cnt,
                'room_number' => $room?->room_number ?? '',
                'tariff' => $tariffUpdated,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to add guest: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Recalculate and persist primary booking totals after a per-night room tariff change.
     */
    private function recalculateBookingTariff(Booking $primaryBooking, float $rawRate): array
    {
        $newRate = round(max(0, $rawRate), 2);
        $nights = max(1, (int) ($primaryBooking->total_nights ?? 1));
        $planPrice = (float) ($primaryBooking->plan_price ?? 0);

        $totalAmount = round(($newRate + $planPrice) * $nights, 2);

        $discPct = (float) ($primaryBooking->discount_percentage ?? 0);
        $discAmt = $discPct > 0
            ? round(($totalAmount * $discPct) / 100, 2)
            : min($totalAmount, (float) ($primaryBooking->discount_amount ?? 0));

        $netAfterDisc = max(0, round($totalAmount - $discAmt, 2));

        $gstPct = (float) ($primaryBooking->gst_percentage ?? 0);
        $gstType = $primaryBooking->gst_type ?: 'exclusive';

        if ($gstPct > 0 && $netAfterDisc > 0) {
            if ($gstType === 'inclusive') {
                $gstAmt = round($netAfterDisc - ($netAfterDisc / (1 + ($gstPct / 100))), 2);
                $payable = $netAfterDisc;
            } else {
                $gstAmt = round(($netAfterDisc * $gstPct) / 100, 2);
                $payable = round($netAfterDisc + $gstAmt, 2);
            }
        } else {
            $gstAmt = 0.00;
            $payable = $netAfterDisc;
        }

        $advPaid = (float) ($primaryBooking->advance_amount ?? 0);
        $settlePaid = (float) Payment::where('booking_id', $primaryBooking->id)
            ->where('payment_type', 'Settlement')
            ->sum('amount');
        $balance = max(0, round($payable - $advPaid - $settlePaid, 2));

        $primaryBooking->room_rate = $newRate;
        $primaryBooking->total_amount = $totalAmount;
        $primaryBooking->discount_amount = $discAmt;
        $primaryBooking->gst_amount = $gstAmt;
        $primaryBooking->payable_amount = $payable;
        $primaryBooking->balance = $balance;
        $primaryBooking->save();

        return [
            'room_rate' => $newRate,
            'total_amount' => $totalAmount,
            'payable_amount' => $payable,
            'balance' => $balance,
        ];
    }

    /**
     * Update Room Tariff / Rate for an occupied room booking & recalculate financials.
     */
    public function updateOccupiedRoomTariff(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'room_rate' => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($validated) {
            $booking = Booking::lockForUpdate()->findOrFail($validated['booking_id']);
            $primaryBooking = $booking->primary_booking_id
                ? (Booking::lockForUpdate()->find($booking->primary_booking_id) ?? $booking)
                : $booking;

            $result = $this->recalculateBookingTariff($primaryBooking, (float) $validated['room_rate']);

            return response()->json([
                'success' => true,
                'message' => 'Room tariff updated to ₹' . number_format($result['room_rate'], 2) . '/night!',
                'room_rate' => $result['room_rate'],
                'total_amount' => $result['total_amount'],
                'payable_amount' => $result['payable_amount'],
                'balance' => $result['balance'],
            ]);
        });
    }

    /**
     * Get dynamic drill-down data for front office dashboard right sidebar statistics
     */
    public function getDrilldownData(Request $request)
    {
        try {
            $type = strtolower($request->query('type', 'occupied'));
            $dateParam = $request->query('date');
            $endDateParam = $request->query('end_date');
            $selectedDate = $dateParam ? Carbon::parse($dateParam)->toDateString() : now()->toDateString();
            $endDate = $endDateParam ? Carbon::parse($endDateParam)->toDateString() : $selectedDate;
            if ($endDate < $selectedDate) {
                $endDate = $selectedDate;
            }

            // 1. Process all rooms with HK, OP, and active bookings matching index() logic
            $dbRooms = Room::with([
                'floorRelation',
                'categoryRelation',
                'beddingConfigRelation',
                'housekeepingHistories.housekeepingStatus',
                'operationalHistories.operationalStatus',
            ])->orderByRaw('CAST(room_number AS UNSIGNED) ASC, room_number ASC')->get();

            $activeGuestsByRoom = Booking::where(function ($q) use ($selectedDate, $endDate) {
                $q->where(function ($sub) use ($endDate) {
                    $sub->whereDate('checkin_date', '<=', $endDate)
                        ->orWhere(function ($sub2) use ($endDate) {
                            $sub2->whereNull('checkin_date')->whereDate('reserve_date', '<=', $endDate);
                        });
                })
                ->where(function ($co) use ($selectedDate) {
                    $co->whereDate('checkout_date', '>=', $selectedDate)
                       ->orWhereNull('checkout_date');
                });
            })
            ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
            ->with(['guest.title', 'additionalBookings.guest', 'plan'])
            ->orderByRaw("CASE WHEN status = 'Checked In' THEN 1 WHEN status = 'Stay Over' THEN 2 WHEN status = 'Arrived' THEN 3 WHEN status = 'Confirmed' THEN 4 ELSE 5 END")
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('room_id');

            $processedRooms = [];
            foreach ($dbRooms as $r) {
                $latestOp = $r->operationalHistories->sortByDesc('id')->first();
                $latestHk = $r->housekeepingHistories->sortByDesc('id')->first();
                $opName = $latestOp?->operationalStatus?->name ?? '';
                $hkName = $latestHk?->housekeepingStatus?->name ?? '';

                $isOpBlocked = (bool)preg_match('/block|blok|maintenance|order/i', $opName);
                $isCleanHk = (bool)preg_match('/clean|sanit|ready|inspect/i', $hkName) && stripos($hkName, 'Dirty') === false;
                $isDirtyHk = stripos($hkName, 'Dirty') !== false || ($latestHk && $latestHk->status === 'pending' && !$isCleanHk);

                $activeGuests = $activeGuestsByRoom->get($r->id, collect());
                $primaryBooking = $activeGuests->first();
                $guest = $primaryBooking?->guest;

                if ($isOpBlocked) {
                    $status = 'blocked';
                    $cleaning = 'Blocked';
                } elseif ($primaryBooking) {
                    $status = 'occupied';
                    $cleaning = $isDirtyHk ? 'Dirty' : 'Cleaned';
                } elseif ($isDirtyHk) {
                    $status = 'dirty';
                    $cleaning = 'Dirty';
                } elseif ($r->status === 'Inactive' && empty($opName)) {
                    $status = 'blocked';
                    $cleaning = 'Blocked';
                } else {
                    $status = 'available';
                    $cleaning = 'Cleaned';
                }

                $additionalGuests = [];
                if ($primaryBooking && $primaryBooking->additionalBookings) {
                    foreach ($primaryBooking->additionalBookings as $ab) {
                        if ($ab->guest) {
                            $additionalGuests[] = [
                                'name' => trim(($ab->guest->title?->name ? $ab->guest->title->name . ' ' : '') . $ab->guest->guest_name),
                                'mobile' => $ab->guest->mobile ?? '-',
                            ];
                        }
                    }
                }

                $guestFullName = $guest ? trim(($guest->title?->name ? $guest->title->name . ' ' : '') . $guest->guest_name) : null;

                $processedRooms[] = [
                    'id' => $r->id,
                    'room_id' => $r->id,
                    'room_number' => (string)$r->room_number,
                    'floor' => $r->floorRelation?->floor ? 'Floor ' . $r->floorRelation->floor : ('Floor ' . ($r->floor ?? '1')),
                    'category' => $r->categoryRelation?->name ?? $r->category ?? 'Deluxe',
                    'bedding' => $r->beddingConfigRelation?->name ?? $r->bedding_config ?? 'Queen Bed',
                    'rate' => (float)($r->rate > 0 ? $r->rate : 3500),
                    'status' => $status,
                    'cleaning' => $cleaning,
                    'housekeeping_status' => $hkName ?: ($status === 'dirty' ? 'Dirty / Housekeeping Due' : 'Cleaned & Inspected'),
                    'operational_status' => $opName ?: ($status === 'blocked' ? 'Out of Order / Blocked' : 'Active In-Service'),
                    'is_occupied' => ($status === 'occupied'),
                    'is_clean' => ($status === 'available' || $cleaning === 'Cleaned'),
                    'is_dirty' => ($status === 'dirty' || $cleaning === 'Dirty'),
                    'is_blocked' => ($status === 'blocked'),
                    'booking_id' => $primaryBooking?->id,
                    'reserve_id' => $primaryBooking?->reserve_id ?: ($primaryBooking ? ('RES-' . $primaryBooking->id) : null),
                    'guest_name' => $guestFullName,
                    'guest_mobile' => $guest?->mobile ?? '-',
                    'guest_city' => $guest?->city ?? '',
                    'checkin_date' => $primaryBooking?->checkin_date ? $primaryBooking->checkin_date->format('d M, Y') : ($primaryBooking?->reserve_date ? $primaryBooking->reserve_date->format('d M, Y') : null),
                    'checkout_date' => $primaryBooking?->checkout_date ? $primaryBooking->checkout_date->format('d M, Y') : null,
                    'total_nights' => (int)($primaryBooking?->total_nights ?? 1),
                    'balance' => (float)($primaryBooking?->balance ?? 0),
                    'advance' => (float)($primaryBooking?->advance_amount ?? 0),
                    'payable' => (float)($primaryBooking?->payable_amount ?? 0),
                    'pax_count' => 1 + count($additionalGuests),
                    'additional_guests' => $additionalGuests,
                ];
            }

            // 2. Unassigned / partial Arrivals (holding remaining unassigned room slots)
            $unassignedArrivals = Booking::with(['guest.title', 'categoryRelation', 'plan', 'additionalBookings'])
                ->whereNull('primary_booking_id')
                ->where(function ($q) use ($selectedDate, $endDate) {
                    $q->whereDate('reserve_date', '<=', $endDate)
                      ->where(function ($co) use ($selectedDate) {
                          $co->whereDate('checkout_date', '>=', $selectedDate)
                             ->orWhereNull('checkout_date');
                      });
                })
                ->where(function ($q) {
                    $q->whereNull('room_id')
                      ->orWhere('requested_rooms', '>', 1);
                })
                ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In'])
                ->get()
                ->filter(fn($b) => $b->getRoomQuotaSummary()['held_unassigned_slots'] > 0)
                ->map(function ($b) {
                    $g = $b->guest;
                    $quota = $b->getRoomQuotaSummary();
                    return [
                        'id' => $b->id,
                        'booking_id' => $b->id,
                        'reserve_id' => $b->reserve_id ?: ('RES-' . $b->id),
                        'guest_name' => $g ? trim(($g->title?->name ? $g->title->name . ' ' : '') . $g->guest_name) : 'Guest',
                        'mobile' => $g?->mobile ?? '-',
                        'city' => $g?->city ?? '',
                        'category' => $b->categoryRelation?->name ?? 'Standard',
                        'plan_name' => $b->plan_name ?: ($b->plan?->plan_name ?? 'EP'),
                        'checkin_date' => $b->checkin_date ? $b->checkin_date->format('d M, Y') : ($b->reserve_date ? $b->reserve_date->format('d M, Y') : '-'),
                        'checkout_date' => $b->checkout_date ? $b->checkout_date->format('d M, Y') : '-',
                        'nights' => (int)($b->total_nights ?? 1),
                        'requested_rooms' => $quota['requested_rooms'],
                        'remaining_rooms' => $quota['held_unassigned_slots'],
                        'requested_guests' => $quota['requested_guests'],
                        'requested_children' => $quota['requested_children'] ?? (int)($b->requested_children ?? 0),
                        'advance' => (float)$b->advance_amount,
                        'balance' => (float)$b->balance,
                        'status' => $b->status,
                        'room_number' => $quota['held_unassigned_slots'] . ' Unassigned Hold(s)',
                    ];
                })->values();

            // 3. Expected Arrivals today
            $expectedArrivals = Booking::with(['guest.title', 'room.categoryRelation', 'categoryRelation', 'plan'])
                ->where(function ($q) use ($selectedDate, $endDate) {
                    $q->whereBetween(\DB::raw('DATE(checkin_date)'), [$selectedDate, $endDate])
                      ->orWhere(function ($sub) use ($selectedDate, $endDate) {
                          $sub->whereNull('checkin_date')->whereBetween(\DB::raw('DATE(reserve_date)'), [$selectedDate, $endDate]);
                      });
                })
                ->where('status', 'Confirmed')
                ->get()
                ->map(function ($b) {
                    $g = $b->guest;
                    return [
                        'id' => $b->id,
                        'booking_id' => $b->id,
                        'reserve_id' => $b->reserve_id ?: ('RES-' . $b->id),
                        'guest_name' => $g ? trim(($g->title?->name ? $g->title->name . ' ' : '') . $g->guest_name) : 'Guest',
                        'mobile' => $g?->mobile ?? '-',
                        'city' => $g?->city ?? '',
                        'room_number' => $b->room?->room_number ? (string)$b->room->room_number : 'Unassigned',
                        'category' => $b->room?->categoryRelation?->name ?? ($b->categoryRelation?->name ?? 'Standard'),
                        'checkin_time' => $b->checkin_time ?: ($b->reserve_time ?: '11:00 AM'),
                        'checkin_date' => $b->checkin_date ? $b->checkin_date->format('d M, Y') : ($b->reserve_date ? $b->reserve_date->format('d M, Y') : '-'),
                        'checkout_date' => $b->checkout_date ? $b->checkout_date->format('d M, Y') : '-',
                        'nights' => (int)($b->total_nights ?? 1),
                        'advance' => (float)$b->advance_amount,
                        'balance' => (float)$b->balance,
                        'status' => $b->status,
                    ];
                });

            // 4. Today's In (Checked In)
            $todaysIn = Booking::with(['guest.title', 'room.categoryRelation', 'categoryRelation', 'plan'])
                ->where(function ($q) use ($selectedDate, $endDate) {
                    $q->whereBetween(\DB::raw('DATE(checkin_date)'), [$selectedDate, $endDate])
                      ->orWhere(function ($sub) use ($selectedDate, $endDate) {
                          $sub->whereNull('checkin_date')->whereBetween(\DB::raw('DATE(reserve_date)'), [$selectedDate, $endDate]);
                      });
                })
                ->whereIn('status', ['Arrived', 'Stay Over', 'Checked In', 'Settlement Done'])
                ->get()
                ->map(function ($b) {
                    $g = $b->guest;
                    $cIn = $b->checkin_date ? ($b->checkin_date instanceof \Carbon\Carbon ? $b->checkin_date->format('d M, Y') : \Carbon\Carbon::parse($b->checkin_date)->format('d M, Y')) : ($b->reserve_date ? ($b->reserve_date instanceof \Carbon\Carbon ? $b->reserve_date->format('d M, Y') : \Carbon\Carbon::parse($b->reserve_date)->format('d M, Y')) : '-');
                    $cOut = $b->checkout_date ? ($b->checkout_date instanceof \Carbon\Carbon ? $b->checkout_date->format('d M, Y') : \Carbon\Carbon::parse($b->checkout_date)->format('d M, Y')) : '-';
                    return [
                        'id' => $b->id,
                        'booking_id' => $b->id,
                        'reserve_id' => $b->reserve_id ?: ('RES-' . $b->id),
                        'guest_name' => $g ? trim(($g->title?->name ? $g->title->name . ' ' : '') . $g->guest_name) : 'Guest',
                        'mobile' => $g?->mobile ?? '-',
                        'city' => $g?->city ?? '',
                        'room_number' => $b->room?->room_number ? (string)$b->room->room_number : 'Assigned',
                        'category' => $b->room?->categoryRelation?->name ?? ($b->categoryRelation?->name ?? 'Standard'),
                        'checkin_time' => $b->checkin_time ?: ($b->reserve_time ?: '11:00 AM'),
                        'checkin_date' => $cIn,
                        'checkout_date' => $cOut,
                        'nights' => (int)($b->total_nights ?? 1),
                        'advance' => (float)$b->advance_amount,
                        'balance' => (float)$b->balance,
                        'status' => $b->status,
                    ];
                });

            // 5. Today's Out (Departures)
            $todaysOut = Booking::with(['guest.title', 'room.categoryRelation', 'categoryRelation', 'plan'])
                ->where(function ($q) use ($selectedDate, $endDate) {
                    $q->whereBetween(\DB::raw('DATE(checkout_date)'), [$selectedDate, $endDate])
                      ->orWhere(function ($sub) use ($selectedDate, $endDate) {
                          $sub->where('status', 'Checked Out')
                              ->whereBetween(\DB::raw('DATE(updated_at)'), [$selectedDate, $endDate]);
                      });
                })
                ->get()
                ->map(function ($b) {
                    $g = $b->guest;
                    $cIn = $b->checkin_date ? ($b->checkin_date instanceof \Carbon\Carbon ? $b->checkin_date->format('d M, Y') : \Carbon\Carbon::parse($b->checkin_date)->format('d M, Y')) : ($b->reserve_date ? ($b->reserve_date instanceof \Carbon\Carbon ? $b->reserve_date->format('d M, Y') : \Carbon\Carbon::parse($b->reserve_date)->format('d M, Y')) : '-');
                    $cOut = $b->checkout_date ? ($b->checkout_date instanceof \Carbon\Carbon ? $b->checkout_date->format('d M, Y') : \Carbon\Carbon::parse($b->checkout_date)->format('d M, Y')) : '-';
                    return [
                        'id' => $b->id,
                        'booking_id' => $b->id,
                        'reserve_id' => $b->reserve_id ?: ('RES-' . $b->id),
                        'guest_name' => $g ? trim(($g->title?->name ? $g->title->name . ' ' : '') . $g->guest_name) : 'Guest',
                        'mobile' => $g?->mobile ?? '-',
                        'city' => $g?->city ?? '',
                        'room_number' => $b->room?->room_number ? (string)$b->room->room_number : '-',
                        'category' => $b->room?->categoryRelation?->name ?? ($b->categoryRelation?->name ?? 'Standard'),
                        'checkout_time' => $b->checkout_time ?: '11:00 AM',
                        'checkin_date' => $cIn,
                        'checkout_date' => $cOut,
                        'nights' => (int)($b->total_nights ?? 1),
                        'balance' => (float)$b->balance,
                        'status' => $b->status,
                        'is_settled' => (float)$b->balance <= 0.01,
                    ];
                });

            // 6. Total Pax Directory (all residing guests and additional occupants)
            $totalPaxList = [];
            foreach ($processedRooms as $prm) {
                if ($prm['is_occupied']) {
                    $totalPaxList[] = [
                        'room_number' => $prm['room_number'],
                        'category' => $prm['category'],
                        'floor' => $prm['floor'],
                        'guest_name' => $prm['guest_name'],
                        'mobile' => $prm['guest_mobile'],
                        'city' => $prm['guest_city'],
                        'pax_count' => $prm['pax_count'],
                        'additional_guests' => $prm['additional_guests'],
                        'checkin_date' => $prm['checkin_date'],
                        'checkout_date' => $prm['checkout_date'],
                        'booking_id' => $prm['booking_id'],
                        'reserve_id' => $prm['reserve_id'],
                        'balance' => $prm['balance'],
                    ];
                }
            }
            foreach ($unassignedArrivals as $ua) {
                $totalPaxList[] = [
                    'room_number' => 'Unassigned (Hold)',
                    'category' => $ua['category'],
                    'floor' => '-',
                    'guest_name' => $ua['guest_name'],
                    'mobile' => $ua['mobile'],
                    'city' => $ua['city'],
                    'pax_count' => 2,
                    'additional_guests' => [],
                    'checkin_date' => $ua['checkin_date'],
                    'checkout_date' => $ua['checkout_date'],
                    'booking_id' => $ua['id'],
                    'reserve_id' => $ua['reserve_id'],
                    'balance' => $ua['balance'],
                ];
            }

            // Groupings for drilldown
            $occupiedRooms = array_values(array_filter($processedRooms, fn($r) => $r['is_occupied']));
            $cleanRooms = array_values(array_filter($processedRooms, fn($r) => $r['is_clean'] && !$r['is_blocked'] && !$r['is_occupied']));
            $dirtyRooms = array_values(array_filter($processedRooms, fn($r) => $r['is_dirty'] && !$r['is_blocked'] && !$r['is_occupied']));
            $blockedRooms = array_values(array_filter($processedRooms, fn($r) => $r['is_blocked']));

            $heldArrivalSlotsSum = $unassignedArrivals->sum('remaining_rooms');
            $counts = [
                'occupied' => count($occupiedRooms) + $heldArrivalSlotsSum,
                'physical_occupied' => count($occupiedRooms),
                'arrival_hold' => $heldArrivalSlotsSum,
                'expected_arrival' => count($expectedArrivals),
                'checked_in' => count($todaysIn),
                'checked_out' => count($todaysOut),
                'total_pax' => array_sum(array_column($totalPaxList, 'pax_count')),
                'cleaned' => count($cleanRooms) + count($occupiedRooms),
                'available' => count($cleanRooms),
                'dirty' => count($dirtyRooms),
                'blocked' => count($blockedRooms),
                'total_rooms' => count($processedRooms),
            ];

            // Resolve target view metadata and records according to requested type
            $viewMode = 'guest';
            $title = '';
            $subtitle = '';
            $badgeColor = 'indigo';
            $items = [];

            switch ($type) {
                case 'occupied':
                case 'occ':
                    $viewMode = 'room';
                    $title = 'Occupied Rooms & Residing Guests';
                    $subtitle = count($occupiedRooms) . ' room(s) actively occupied (' . $counts['occupied'] . ' reserved including arrival holds)';
                    $badgeColor = 'rose';
                    $items = $occupiedRooms;
                    break;

                case 'cleaned':
                case 'clean':
                    $viewMode = 'room';
                    $title = 'Cleaned & Ready Rooms';
                    $subtitle = count($cleanRooms) . ' vacant room(s) cleaned & inspected for arrivals';
                    $badgeColor = 'emerald';
                    $items = $cleanRooms;
                    break;

                case 'dirty':
                    $viewMode = 'room';
                    $title = 'Dirty / Housekeeping Due Rooms';
                    $subtitle = count($dirtyRooms) . ' room(s) require cleaning or inspection';
                    $badgeColor = 'amber';
                    $items = $dirtyRooms;
                    break;

                case 'blocked':
                case 'block':
                    $viewMode = 'room';
                    $title = 'Blocked / Out of Order Rooms';
                    $subtitle = count($blockedRooms) . ' room(s) currently under maintenance or blocked';
                    $badgeColor = 'slate';
                    $items = $blockedRooms;
                    break;

                case 'arrival_hold':
                    $viewMode = 'guest';
                    $title = 'Arrivals Holding Room Inventory';
                    $subtitle = count($unassignedArrivals) . ' confirmed arrival(s) holding rooms without assignment';
                    $badgeColor = 'amber';
                    $items = $unassignedArrivals;
                    break;

                case 'expected_arrival':
                    $viewMode = 'guest';
                    $title = 'Expected Arrivals for ' . Carbon::parse($selectedDate)->format('d M, Y');
                    $subtitle = count($expectedArrivals) . ' guest(s) expected to arrive';
                    $badgeColor = 'cyan';
                    $items = $expectedArrivals;
                    break;

                case 'checked_in':
                case 'today_in':
                    $viewMode = 'guest';
                    $title = 'Today\'s Checked-In Guests';
                    $subtitle = count($todaysIn) . ' check-in record(s) on ' . Carbon::parse($selectedDate)->format('d M, Y');
                    $badgeColor = 'emerald';
                    $items = $todaysIn;
                    break;

                case 'checked_out':
                case 'today_out':
                    $viewMode = 'guest';
                    $title = 'Today\'s Departures & Checked-Out';
                    $subtitle = count($todaysOut) . ' checkout record(s) on ' . Carbon::parse($selectedDate)->format('d M, Y');
                    $badgeColor = 'rose';
                    $items = $todaysOut;
                    break;

                case 'total_pax':
                    $viewMode = 'guest';
                    $title = 'Total Residing Pax & Occupants';
                    $subtitle = $counts['total_pax'] . ' total guest occupant(s) across in-house rooms';
                    $badgeColor = 'indigo';
                    $items = $totalPaxList;
                    break;

                case 'occupancy':
                default:
                    $viewMode = 'room';
                    $title = 'Hotel Sagar Sonnet - Live Occupancy Directory';
                    $subtitle = $counts['occupied'] . '/' . $counts['total_rooms'] . ' Rooms Occupied (' . ($counts['total_rooms'] > 0 ? round(($counts['occupied'] / $counts['total_rooms']) * 100, 1) : 0) . '%)';
                    $badgeColor = 'indigo';
                    $items = $processedRooms;
                    break;
            }

            return response()->json([
                'success' => true,
                'type' => $type,
                'view_mode' => $viewMode,
                'title' => $title,
                'subtitle' => $subtitle,
                'badge_color' => $badgeColor,
                'counts' => $counts,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load drilldown data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dedicated Front Office Directory Page for right sidebar statistics
     */
    public function directoryPage(Request $request)
    {
        $type = strtolower($request->query('type', 'occupied'));
        $dateParam = $request->query('date');
        $endDateParam = $request->query('end_date');
        $selectedDate = $dateParam ? Carbon::parse($dateParam)->toDateString() : now()->toDateString();
        $endDate = $endDateParam ? Carbon::parse($endDateParam)->toDateString() : $selectedDate;
        if ($endDate < $selectedDate) {
            $endDate = $selectedDate;
        }

        $payload = $this->getDrilldownData($request)->getData(true);

        if (empty($payload['success'])) {
            abort(500, $payload['message'] ?? 'Unable to load directory data.');
        }

        if ($request->query('export') === 'excel') {
            $viewMode = $payload['view_mode'] ?? 'room';
            $items = $payload['items'] ?? [];
            $search = strtolower(trim((string) $request->query('search', '')));

            if ($search !== '') {
                $items = array_values(array_filter($items, function ($item) use ($viewMode, $search) {
                    if ($viewMode === 'room') {
                        $hay = strtolower(
                            ($item['room_number'] ?? '') . ' ' .
                            ($item['category'] ?? '') . ' ' .
                            ($item['floor'] ?? '') . ' ' .
                            ($item['guest_name'] ?? '') . ' ' .
                            ($item['guest_mobile'] ?? '') . ' ' .
                            ($item['reserve_id'] ?? '')
                        );
                    } else {
                        $gName = $item['guest_name'] ?? ($item['primary_guest'] ?? '');
                        $hay = strtolower(
                            ($item['room_number'] ?? '') . ' ' .
                            $gName . ' ' .
                            ($item['mobile'] ?? '') . ' ' .
                            ($item['reserve_id'] ?? '') . ' ' .
                            ($item['category'] ?? '') . ' ' .
                            ($item['city'] ?? '')
                        );
                    }
                    return str_contains($hay, $search);
                }));
            }

            $rows = [];
            if ($viewMode === 'room') {
                $headers = ['#', 'Room', 'Floor', 'Category', 'Bedding', 'Rate / Night (₹)', 'Housekeeping', 'Status', 'Guest Name', 'Mobile', 'Booking Ref', 'Check-In', 'Check-Out', 'Pax', 'Due Balance (₹)'];
                foreach ($items as $idx => $rm) {
                    $isOcc = !empty($rm['is_occupied']) || ($rm['status'] ?? '') === 'occupied';
                    $isDirty = !empty($rm['is_dirty']) || ($rm['status'] ?? '') === 'dirty';
                    $isBlocked = !empty($rm['is_blocked']) || ($rm['status'] ?? '') === 'blocked';
                    $statusLabel = $isOcc ? 'Occupied' : ($isDirty ? 'Dirty' : ($isBlocked ? 'Blocked' : 'Available'));

                    $rows[] = [
                        $idx + 1,
                        $rm['room_number'] ?? '-',
                        $rm['floor'] ?? '-',
                        $rm['category'] ?? '-',
                        $rm['bedding'] ?? '-',
                        round((float) ($rm['rate'] ?? 0), 2),
                        $rm['housekeeping_status'] ?? '-',
                        $statusLabel,
                        $isOcc ? ($rm['guest_name'] ?? '-') : '-',
                        $isOcc ? ($rm['guest_mobile'] ?? '-') : '-',
                        $isOcc ? ($rm['reserve_id'] ?? '-') : '-',
                        $isOcc ? ($rm['checkin_date'] ?? '-') : '-',
                        $isOcc ? ($rm['checkout_date'] ?? '-') : '-',
                        $isOcc ? (int) ($rm['pax_count'] ?? 1) : 0,
                        $isOcc ? round((float) ($rm['balance'] ?? 0), 2) : 0.0,
                    ];
                }
            } else {
                $headers = ['#', 'Room', 'Guest Name', 'Additional Guests', 'Mobile', 'City', 'Booking Ref', 'Category', 'Check-In', 'Check-Out', 'Nights', 'Pax', 'Status', 'Advance (₹)', 'Due Balance (₹)'];
                foreach ($items as $idx => $g) {
                    $isHold = ($type === 'arrival_hold') || (($g['room_number'] ?? '') === 'Unassigned (Hold)');
                    $gName = $g['guest_name'] ?? ($g['primary_guest'] ?? 'Guest');
                    $addNames = !empty($g['additional_guests'])
                        ? collect($g['additional_guests'])->pluck('name')->filter()->implode(', ')
                        : '-';

                    $rows[] = [
                        $idx + 1,
                        $isHold ? 'HOLD' : ('R' . ($g['room_number'] ?? '-')),
                        $gName,
                        $addNames ?: '-',
                        $g['mobile'] ?? '-',
                        $g['city'] ?? '-',
                        $g['reserve_id'] ?? '-',
                        $g['category'] ?? '-',
                        $g['checkin_date'] ?? '-',
                        $g['checkout_date'] ?? '-',
                        (int) ($g['nights'] ?? 1),
                        (int) ($g['pax_count'] ?? 1),
                        $g['status'] ?? '-',
                        round((float) ($g['advance'] ?? 0), 2),
                        round((float) ($g['balance'] ?? 0), 2),
                    ];
                }
            }

            $dateRangeStr = ($selectedDate === $endDate) ? $selectedDate : "{$selectedDate} to {$endDate}";
            $subtitle = 'Filter: ' . strtoupper($type) . ' | Date: ' . $dateRangeStr . ($search !== '' ? ' | Search: ' . $search : '');

            return \App\Support\ExcelExportHelper::downloadXls(
                "directory_{$type}_{$selectedDate}.xlsx",
                'HOTEL SAGAR SONNET — ' . strtoupper($payload['title'] ?? 'DIRECTORY'),
                $subtitle,
                [[
                    'heading' => ($payload['title'] ?? 'Directory') . ' (' . count($rows) . ' records)',
                    'headers' => $headers,
                    'rows' => $rows,
                ]]
            );
        }

        $housekeepingStates = HousekeepingState::where('status', 'Active')->get();
        $operationalStatuses = OperationalStatus::where('status', 'Active')->get();

        return view('frontoffice.dashboard.directory', [
            'type' => $type,
            'selectedDate' => $selectedDate,
            'endDate' => $endDate,
            'payload' => $payload,
            'housekeepingStates' => $housekeepingStates,
            'operationalStatuses' => $operationalStatuses,
        ]);
    }
}
