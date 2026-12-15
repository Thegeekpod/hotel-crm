<?php

namespace App\Http\Controllers\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\NightAudit;
use App\Models\Payment;
use App\Models\PaymentMode;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\Checkout;
use App\Models\Settlement;
use App\Models\Plan;
use App\Models\RoomMaintenance;
use App\Models\HousekeepingState;
use App\Models\OperationalStatus;
use App\Models\RoomHousekeepingHistory;
use App\Models\RoomOperationalHistory;
use App\Services\FoodAdvanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class NightAuditController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->toDateString();
        $filterParam = $request->query('filter');
        $fromParam = $request->query('from_date');
        $toParam = $request->query('to_date');
        $selectedDate = $request->query('date', $today);

        try {
            $selectedCarbon = Carbon::parse($selectedDate);
            $selectedDate = $selectedCarbon->toDateString();
        } catch (\Exception $e) {
            $selectedDate = $today;
            $selectedCarbon = Carbon::parse($selectedDate);
        }

        if ($filterParam === 'all') {
            $filterMode = 'all';
            $fromDate = '2020-01-01';
            $toDate = $today;
            $filterLabel = 'All Time';
        } elseif (!empty($fromParam) || !empty($toParam)) {
            $filterMode = 'range';
            try {
                $fromDate = $fromParam ? Carbon::parse($fromParam)->toDateString() : $selectedDate;
            } catch (\Exception $e) {
                $fromDate = $selectedDate;
            }
            try {
                $toDate = $toParam ? Carbon::parse($toParam)->toDateString() : $fromDate;
            } catch (\Exception $e) {
                $toDate = $fromDate;
            }
            if ($fromDate > $toDate) {
                [$fromDate, $toDate] = [$toDate, $fromDate];
            }
            $selectedDate = $toDate;
            $selectedCarbon = Carbon::parse($selectedDate);
            $filterLabel = Carbon::parse($fromDate)->format('d M Y') . ' – ' . Carbon::parse($toDate)->format('d M Y');
        } else {
            $filterMode = 'single';
            $fromDate = $selectedDate;
            $toDate = $selectedDate;
            $filterLabel = Carbon::parse($selectedDate)->format('l, d F Y');
        }

        $isAllFilter = ($filterMode === 'all');
        $isToday = ($filterMode === 'single' && $selectedDate === $today);
        $prevDate = $selectedCarbon->copy()->subDay()->toDateString();
        $nextDate = $selectedCarbon->copy()->addDay()->toDateString();

        // 1. Existing Audit for this date if already run
        $existingAudit = NightAudit::whereDate('audit_date', $selectedDate)->first();

        // 2. PAYMENTS & COLLECTIONS
        $paymentsQuery = Payment::with(['guest.title', 'booking.room', 'booking.payments', 'booking.settlements', 'paymentMode'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->where(function ($sub) use ($fromDate, $toDate) {
                    $sub->where(function ($d) use ($fromDate, $toDate) {
                        $d->whereDate('payment_date', '>=', $fromDate)
                          ->whereDate('payment_date', '<=', $toDate);
                    })->orWhere(function ($d2) use ($fromDate, $toDate) {
                        $d2->whereNull('payment_date')
                           ->whereDate('created_at', '>=', $fromDate)
                           ->whereDate('created_at', '<=', $toDate);
                    });
                });
            })
            ->orderBy('id', 'desc');

        $paymentsList = $paymentsQuery->get();

        $totalPayments = (float)$paymentsList->sum('amount');
        $advancePayments = (float)$paymentsList->where('payment_type', 'Advance')->sum('amount');
        $settlementPayments = (float)$paymentsList->where('payment_type', 'Settlement')->sum('amount');
        $runningPayments = (float)$paymentsList->whereNotIn('payment_type', ['Advance', 'Settlement'])->sum('amount');

        // Payment Mode breakdown
        $paymentModes = PaymentMode::where('status', 'Active')->get();
        $modeBreakdown = [];
        $cashCollection = 0;
        $upiCollection = 0;
        $cardCollection = 0;
        $bankCollection = 0;
        $otherCollection = 0;

        foreach ($paymentModes as $pm) {
            $modeTotal = (float)$paymentsList->where('payment_mode_id', $pm->id)->sum('amount');
            $modeName = strtolower($pm->name);
            $modeBreakdown[] = [
                'name' => $pm->name,
                'amount' => $modeTotal,
                'count' => $paymentsList->where('payment_mode_id', $pm->id)->count()
            ];

            if (str_contains($modeName, 'cash')) {
                $cashCollection += $modeTotal;
            } elseif (str_contains($modeName, 'upi') || str_contains($modeName, 'gpay') || str_contains($modeName, 'phonepe') || str_contains($modeName, 'paytm')) {
                $upiCollection += $modeTotal;
            } elseif (str_contains($modeName, 'card') || str_contains($modeName, 'pos') || str_contains($modeName, 'credit') || str_contains($modeName, 'debit')) {
                $cardCollection += $modeTotal;
            } elseif (str_contains($modeName, 'bank') || str_contains($modeName, 'neft') || str_contains($modeName, 'rtgs') || str_contains($modeName, 'transfer')) {
                $bankCollection += $modeTotal;
            } else {
                $otherCollection += $modeTotal;
            }
        }

        // Catch payments with no linked mode
        $unspecifiedPayments = (float)$paymentsList->whereNull('payment_mode_id')->sum('amount');
        if ($unspecifiedPayments > 0) {
            $otherCollection += $unspecifiedPayments;
            $modeBreakdown[] = [
                'name' => 'Direct / Unspecified',
                'amount' => $unspecifiedPayments,
                'count' => $paymentsList->whereNull('payment_mode_id')->count()
            ];
        }

        // 2b. Direct Settled POS Payments (Bills only - exclude running KOTs)
        $posTakeaways = \App\Models\PosOrder::with(['items', 'tableManage', 'booking.guest', 'room'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->whereDate('created_at', '>=', $fromDate)
                  ->whereDate('created_at', '<=', $toDate);
            })
            ->where('is_kot', false)
            ->where('status', '!=', 'Cancelled')
            ->whereNotIn('payment_status', ['Transferred to Room', 'Transferred to RF'])
            ->whereNotIn('billing_type', ['Charged to Room Folio', 'Pending Settlement'])
            ->where('payment_status', 'Paid')
            ->orderBy('id', 'asc')
            ->get();

        $takeawayCash = 0;
        $takeawayUpi = 0;
        foreach ($posTakeaways as $pwi) {
            $amt = (float)$pwi->total_amount;
            $totalPayments += $amt;
            if (in_array(strtolower((string)$pwi->billing_type), ['cash paid', 'cash'], true)) {
                $cashCollection += $amt;
                $takeawayCash += $amt;
            } else {
                $upiCollection += $amt;
                $takeawayUpi += $amt;
            }
        }
        if ($takeawayCash > 0 || $takeawayUpi > 0) {
            $modeBreakdown[] = [
                'name' => 'POS Restaurant Direct Collections',
                'amount' => round($takeawayCash + $takeawayUpi, 2),
                'count' => $posTakeaways->count()
            ];
        }

        // 2c. Banquet Payments (Advance & Final Settlements)
        $banquetPayments = \App\Models\BanquateBookingPayment::with(['booking.hall'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->where(function ($sub) use ($fromDate, $toDate) {
                    $sub->whereDate('paid_at', '>=', $fromDate)->whereDate('paid_at', '<=', $toDate)
                        ->orWhere(function ($sub2) use ($fromDate, $toDate) {
                            $sub2->whereNull('paid_at')
                                 ->whereDate('created_at', '>=', $fromDate)
                                 ->whereDate('created_at', '<=', $toDate);
                        });
                });
            })
            ->orderBy('id', 'desc')
            ->get();

        foreach ($banquetPayments as $bp) {
            $amt = (float)$bp->amount;
            $totalPayments += $amt;
            if ($bp->payment_type === 'Advance') {
                $advancePayments += $amt;
            } elseif ($bp->payment_type === 'Settlement') {
                $settlementPayments += $amt;
            } else {
                $runningPayments += $amt;
            }
            $m = strtolower((string)($bp->payment_mode ?? ''));
            if (str_contains($m, 'cash')) { $cashCollection += $amt; }
            elseif (str_contains($m, 'upi') || str_contains($m, 'gpay') || str_contains($m, 'phonepe') || str_contains($m, 'paytm') || str_contains($m, 'qr')) { $upiCollection += $amt; }
            elseif (str_contains($m, 'card') || str_contains($m, 'pos')) { $cardCollection += $amt; }
            elseif (str_contains($m, 'bank') || str_contains($m, 'neft') || str_contains($m, 'rtgs')) { $bankCollection += $amt; }
            else { $otherCollection += $amt; }
        }
        if ($banquetPayments->count() > 0) {
            $modeBreakdown[] = [
                'name' => 'Banquet Collections',
                'amount' => (float)$banquetPayments->sum('amount'),
                'count' => $banquetPayments->count(),
            ];
        }

        // 3. ROOMS & INVENTORY DATA (Rooms Data)
        $allRooms = Room::with(['categoryRelation', 'floorRelation', 'beddingConfigRelation', 'operationalHistories.operationalStatus', 'housekeepingHistories.housekeepingStatus'])->get();
        $totalRoomsCount = $allRooms->count();

        // Active bookings occupying rooms on selected date / range
        $activeBookingsOnDate = Booking::with(['guest.title', 'room.categoryRelation', 'plan', 'payments'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->where(function ($sub) use ($toDate) {
                    $sub->whereDate('checkin_date', '<=', $toDate)
                        ->orWhere(function ($sub2) use ($toDate) {
                            $sub2->whereNull('checkin_date')->whereDate('reserve_date', '<=', $toDate);
                        });
                })
                ->where(function ($co) use ($fromDate) {
                    $co->whereDate('checkout_date', '>=', $fromDate)
                       ->orWhereNull('checkout_date');
                });
            })
            ->whereNotIn('status', ['Cancelled', 'Checked Out'])
            ->get();

        $occupiedRoomIds = $activeBookingsOnDate->pluck('room_id')->filter()->unique()->toArray();
        $occupiedRoomsCount = count($occupiedRoomIds);
        $occupiedRooms = $allRooms->whereIn('id', $occupiedRoomIds)->values();

        // Maintenance / Out of order rooms
        $activeMaintenanceRooms = RoomMaintenance::where('status', 'In Progress')->pluck('room_id')->toArray();
        $maintenanceRoomsCount = count(array_unique($activeMaintenanceRooms));

        $vacantRoomsCount = max(0, $totalRoomsCount - $occupiedRoomsCount - $maintenanceRoomsCount);
        $occupancyRate = $totalRoomsCount > 0 ? round(($occupiedRoomsCount / $totalRoomsCount) * 100, 2) : 0.00;

        // Housekeeping states
        $dirtyRoomsCount = 0;
        $cleanRoomsCount = 0;
        foreach ($allRooms as $rm) {
            $latestHk = $rm->housekeepingHistories->sortByDesc('id')->first();
            $hkName = strtolower($latestHk?->housekeepingStatus?->name ?? ($latestHk?->housekeepingState?->name ?? 'clean'));
            if (str_contains($hkName, 'dirty') || str_contains($hkName, 'cleaning') || str_contains($hkName, 'touch up')) {
                $dirtyRoomsCount++;
            } else {
                $cleanRoomsCount++;
            }
        }

        // Housekeeping History Logs for selected audit date / range
        $todayHousekeepingHistories = RoomHousekeepingHistory::with(['room.categoryRelation', 'room.floorRelation', 'housekeepingStatus'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->where(function ($sub) use ($fromDate, $toDate) {
                    $sub->whereBetween(DB::raw('DATE(created_at)'), [$fromDate, $toDate])
                        ->orWhereBetween(DB::raw('DATE(start_time)'), [$fromDate, $toDate])
                        ->orWhereBetween(DB::raw('DATE(completion_time)'), [$fromDate, $toDate]);
                });
            })
            ->orderBy('id', 'desc')
            ->get();

        // Operational History Logs for selected audit date / range
        $todayOperationalHistories = RoomOperationalHistory::with(['room.categoryRelation', 'room.floorRelation', 'operationalStatus'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->whereDate('created_at', '>=', $fromDate)
                  ->whereDate('created_at', '<=', $toDate);
            })
            ->orderBy('id', 'desc')
            ->get();

        // Room Revenue for the day (synced with editable room_rate, plan_price, plan_discount_amount & gst_type)
        $dailyRoomRevenue = 0;
        $dailyFoodRevenue = 0;
        $dailyTaxAmount = 0;
        $dailyDiscountAmount = 0;
        $totalDailyRevenue = 0;

        foreach ($activeBookingsOnDate as $b) {
            $nights = max(1, (int)$b->total_nights);
            $roomRatePerDay = (float)($b->room_rate > 0 ? $b->room_rate : ($b->total_amount / $nights));
            $dailyRoomRevenue += $roomRatePerDay;

            $planObj = $b->plan;
            $planPricePerDay = (float)($b->plan_price !== null ? $b->plan_price : ($planObj?->price ?? 0));
            $dailyFoodRevenue += $planPricePerDay;

            $taxPerDay = (float)($b->gst_amount / $nights);
            $dailyTaxAmount += $taxPerDay;

            $discountPerDay = (float)(($b->discount_amount + ($b->plan_discount_amount ?? 0)) / $nights);
            $dailyDiscountAmount += $discountPerDay;

            if ((float)$b->payable_amount > 0) {
                $totalDailyRevenue += (float)($b->payable_amount / $nights);
            } else {
                $isInclusive = ($b->gst_type === 'inclusive');
                $totalDailyRevenue += ($isInclusive
                    ? ($roomRatePerDay + $planPricePerDay - $discountPerDay)
                    : ($roomRatePerDay + $planPricePerDay + $taxPerDay - $discountPerDay));
            }
        }

        $dailyRoomRevenue = round($dailyRoomRevenue, 2);
        $dailyFoodRevenue = round($dailyFoodRevenue, 2);
        $dailyTaxAmount = round($dailyTaxAmount, 2);
        $dailyDiscountAmount = round($dailyDiscountAmount, 2);
        $totalDailyRevenue = round($totalDailyRevenue, 2);

        $adr = $occupiedRoomsCount > 0 ? round($dailyRoomRevenue / $occupiedRoomsCount, 2) : 0.00;
        $revpar = $totalRoomsCount > 0 ? round($dailyRoomRevenue / $totalRoomsCount, 2) : 0.00;

        // 4. FOOD & MEAL PLANS (Khabar Data)
        $mealPlanCounts = [
            'EP' => 0,  // Room Only
            'CP' => 0,  // Bed & Breakfast
            'MAP' => 0, // Half Board (Breakfast + Dinner)
            'AP' => 0,  // Full Board (All Meals)
            'OTHER' => 0
        ];

        $mealPlansList = [];
        foreach ($activeBookingsOnDate as $b) {
            $planName = $b->plan_name ?: ($b->plan?->plan_name ?: 'Room Only (EP)');
            $planUpper = strtoupper($planName);
            $pax = 1; // 1 primary guest

            if (str_contains($planUpper, 'AP') || str_contains($planUpper, 'AMERICAN')) {
                $mealPlanCounts['AP']++;
                $planCode = 'AP';
            } elseif (str_contains($planUpper, 'MAP') || str_contains($planUpper, 'MODIFIED')) {
                $mealPlanCounts['MAP']++;
                $planCode = 'MAP';
            } elseif (str_contains($planUpper, 'CP') || str_contains($planUpper, 'CONTINENTAL') || str_contains($planUpper, 'BREAKFAST')) {
                $mealPlanCounts['CP']++;
                $planCode = 'CP';
            } else {
                $mealPlanCounts['EP']++;
                $planCode = 'EP';
            }

            $mealPlansList[] = [
                'room_number' => $b->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($b->room->room_number))) : 'Unassigned',
                'guest_name' => ($b->guest?->title?->name ? $b->guest->title->name . ' ' : '') . ($b->guest?->guest_name ?? 'Guest'),
                'plan_name' => $b->plan_name ?: $planName,
                'plan_code' => $planCode,
                'plan_price' => (float)($b->plan_price ?? ($b->plan?->price ?? 0)),
                'plan_original_price' => (float)($b->plan_original_price ?? ($b->plan?->price ?? 0)),
                'plan_discount_amount' => (float)($b->plan_discount_amount ?? 0),
                'pax' => $pax
            ];
        }

        // 5. GUEST MOVEMENT & ACTIVITY
        // Arrivals (scheduled check-in on this date / range)
        $arrivalsQuery = Booking::with(['guest.title', 'room.categoryRelation', 'registrationType'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->where(function ($sub) use ($fromDate, $toDate) {
                    $sub->where(function ($d) use ($fromDate, $toDate) {
                        $d->whereDate('checkin_date', '>=', $fromDate)
                          ->whereDate('checkin_date', '<=', $toDate);
                    })->orWhere(function ($d2) use ($fromDate, $toDate) {
                        $d2->whereNull('checkin_date')
                           ->whereDate('reserve_date', '>=', $fromDate)
                           ->whereDate('reserve_date', '<=', $toDate);
                    });
                });
            })
            ->where('status', '!=', 'Cancelled')
            ->get();
        $arrivalsCount = $arrivalsQuery->count();
        $checkedInArrivalsCount = $arrivalsQuery->whereIn('status', ['Checked In', 'Stay Over', 'Settlement Done'])->count();
        $pendingArrivalsCount = $arrivalsQuery->whereIn('status', ['Confirmed', 'Arrived', 'Tentative'])->count();

        // Departures (scheduled or actual checkouts on this date / range)
        $departuresQuery = Booking::with(['guest.title', 'room.categoryRelation'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->whereDate('checkout_date', '>=', $fromDate)
                  ->whereDate('checkout_date', '<=', $toDate);
            })
            ->get();
        $departuresCount = $departuresQuery->count();

        // Actual checkouts completed from checkouts table
        $checkoutsCompletedToday = Checkout::with(['guest.title', 'room', 'booking', 'checkedOutBy'])
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->whereDate('checkout_date', '>=', $fromDate)
                  ->whereDate('checkout_date', '<=', $toDate);
            })
            ->get();
        $completedCheckoutsCount = $checkoutsCompletedToday->count();

        // Pending checkouts
        $pendingCheckouts = Booking::with(['guest.title', 'room'])
            ->when(!$isAllFilter, fn ($q) => $q->whereDate('checkout_date', '<=', $toDate))
            ->whereNotIn('status', ['Checked Out', 'Cancelled', 'Settlement Done'])
            ->get();
        $pendingDeparturesCount = $pendingCheckouts->count();

        // Total In-House Guests currently in rooms
        $inHouseBookings = Booking::with(['guest.title', 'room.categoryRelation', 'room.floorRelation', 'plan'])
            ->whereIn('status', ['Checked In', 'Stay Over', 'Arrived'])
            ->get();
        $inHouseGuestsCount = $inHouseBookings->count();

        // Key active bookings by room_id for fast lookup in Today Rooms table
        $activeBookingsByRoom = $activeBookingsOnDate->keyBy('room_id');
        $activeBookingsGroupedByRoom = $activeBookingsOnDate->groupBy('room_id');

        // 5.1. BOOKING LEDGERS (Grouped by Booking Number with Rooms & Extra Services)
        $ledgerData = $this->getBookingLedgers($fromDate, $toDate, $isAllFilter);
        $bookingLedgers = $ledgerData['bookingLedgers'];
        $todayAllBookings = $bookingLedgers; // Backward compatibility alias
        $totalRoomChargesAll = $ledgerData['totalRoomCharges'];
        $totalExtraChargesAll = $ledgerData['totalExtraCharges'];
        $totalGrandBillAll = $ledgerData['totalGrandBill'];
        $totalPaidAll = $ledgerData['totalPaid'];
        $totalRemainingAll = $ledgerData['totalRemaining'];
        $totalBookingsBill = $totalGrandBillAll;
        $totalUnsettledAmount = $totalRemainingAll;
        $totalSettledAmount = $ledgerData['totalPaid'];
        $unsettledBookingsCount = $ledgerData['unsettledCount'];
        $settledBookingsCount = $ledgerData['settledCount'];

        // 5.2. Active Dining Tables & Running KOTs (POS restaurant dining sessions in progress)
        $activeDiningKots = \App\Models\PosOrder::where('is_kot', true)
            ->whereNull('parent_order_id')
            ->where('status', '!=', 'Cancelled')
            ->where('payment_status', 'Pending')
            ->with(['tableManage', 'booking.guest', 'room', 'items'])
            ->get();
        $activeDiningKotsCount = $activeDiningKots->count();
        $activeDiningTablesCount = $activeDiningKots->pluck('table_id')->filter()->unique()->count();
        $activeDiningTotal = (float)$activeDiningKots->sum('total_amount');

        // 6. Pre-Audit Checklist Warnings
        $checklist = [
            [
                'title' => 'Pending Expected Arrivals',
                'description' => "{$pendingArrivalsCount} guest(s) expected to arrive today have not yet completed check-in.",
                'passed' => ($pendingArrivalsCount === 0),
                'count' => $pendingArrivalsCount,
                'type' => 'warning'
            ],
            [
                'title' => 'Pending Overdue Departures',
                'description' => "{$pendingDeparturesCount} room(s) due for check-out are still occupied in-house.",
                'passed' => ($pendingDeparturesCount === 0),
                'count' => $pendingDeparturesCount,
                'type' => 'warning'
            ],
            [
                'title' => 'Restaurant Dining Tables & KOTs',
                'description' => $activeDiningTablesCount > 0
                    ? "{$activeDiningTablesCount} table(s) have {$activeDiningKotsCount} running KOT(s) (₹ " . number_format($activeDiningTotal, 2) . ") pending bill settlement."
                    : "All dining tables are settled and available. No pending running KOTs.",
                'passed' => ($activeDiningTablesCount === 0),
                'count' => $activeDiningTablesCount,
                'type' => $activeDiningTablesCount > 0 ? 'warning' : 'success'
            ],
            [
                'title' => 'Housekeeping Dirty Rooms',
                'description' => "{$dirtyRoomsCount} room(s) are currently marked dirty or under cleaning.",
                'passed' => ($dirtyRoomsCount === 0),
                'count' => $dirtyRoomsCount,
                'type' => 'info'
            ],
            [
                'title' => 'Collections Audited',
                'description' => "Total collection received today: ₹ " . number_format($totalPayments, 2) . " across " . count($paymentsList) . " payment transaction(s).",
                'passed' => true,
                'count' => count($paymentsList),
                'type' => 'success'
            ],
        ];

        // 7. Recent Past Night Audits Log (Last 15 audits)
        $pastAudits = NightAudit::with('auditor')
            ->orderBy('audit_date', 'desc')
            ->limit(15)
            ->get();

        // 8. If viewing a past date that is already completed, freeze and lock from stored record.
        // For today ($isToday), always compute live real-time values so re-audits reflect latest payments & checkouts!
        if ($existingAudit && !$isToday) {
            $totalPayments = (float)$existingAudit->total_payments;
            $advancePayments = (float)$existingAudit->advance_payments;
            $settlementPayments = (float)$existingAudit->settlement_payments;
            $cashCollection = (float)$existingAudit->cash_collection;
            $upiCollection = (float)$existingAudit->upi_collection;
            $cardCollection = (float)$existingAudit->card_collection;
            $bankCollection = (float)$existingAudit->bank_collection;
            $otherCollection = (float)$existingAudit->other_collection;
            $dailyRoomRevenue = (float)$existingAudit->room_revenue;
            $dailyFoodRevenue = (float)$existingAudit->food_revenue;
            $totalDailyRevenue = (float)$existingAudit->total_revenue;
            $occupancyRate = (float)$existingAudit->occupancy_rate;
            $occupiedRoomsCount = (int)$existingAudit->occupied_rooms;
            $vacantRoomsCount = (int)$existingAudit->vacant_rooms;
            $totalRoomsCount = (int)$existingAudit->total_rooms;
            $maintenanceRoomsCount = (int)$existingAudit->maintenance_rooms;
            $adr = (float)$existingAudit->adr;
            $revpar = (float)$existingAudit->revpar;
            $mealPlanCounts['EP'] = (int)$existingAudit->ep_plan_count;
            $mealPlanCounts['CP'] = (int)$existingAudit->cp_plan_count;
            $mealPlanCounts['MAP'] = (int)$existingAudit->map_plan_count;
            $mealPlanCounts['AP'] = (int)$existingAudit->ap_plan_count;
        }

        // 5. Store Incoming Stock (Inward Purchases)
        $inwardStockQuery = \App\Models\StoreMovement::with(['posItem', 'item'])
            ->where('type', 'IN')
            ->when(!$isAllFilter, function ($q) use ($fromDate, $toDate) {
                $q->whereDate('created_at', '>=', $fromDate)
                  ->whereDate('created_at', '<=', $toDate);
            })
            ->whereNotNull('total_cost')
            ->where('total_cost', '>', 0)
            ->orderBy('id', 'desc');

        $inwardStockMovements = $inwardStockQuery->get();
        $totalInwardAmount = (float)$inwardStockMovements->sum('total_cost');

        if ($request->query('export') === 'excel') {
            $isAll = $isAllFilter || $request->query('scope') === 'all';

            if ($isAll) {
                $allAudits = NightAudit::orderBy('audit_date', 'desc')->get();
                $allPayments = Payment::with(['guest.title', 'booking.room', 'paymentMode'])->orderBy('id', 'desc')->get();

                $auditRows = $allAudits->map(fn ($a) => [
                    $a->audit_date ? Carbon::parse($a->audit_date)->format('d M Y') : '-',
                    $a->auditor_name ?: 'Auditor',
                    (int) ($a->total_rooms ?? 0),
                    (int) ($a->occupied_rooms ?? 0),
                    (float) ($a->occupancy_rate ?? 0),
                    (float) ($a->room_revenue ?? 0),
                    (float) ($a->food_revenue ?? 0),
                    (float) ($a->tax_amount ?? 0),
                    (float) ($a->discount_amount ?? 0),
                    (float) ($a->total_revenue ?? 0),
                    (float) ($a->total_payments ?? 0),
                    $a->status ?? 'Completed',
                    $a->completed_at ? Carbon::parse($a->completed_at)->format('d M Y, h:i A') : '-',
                ])->all();

                $payRows = $allPayments->map(fn ($p) => [
                    $p->payment_date ? Carbon::parse($p->payment_date)->format('d M Y') : ($p->created_at ? $p->created_at->format('d M Y') : '-'),
                    $p->booking?->reserve_id ?: ('#BK-' . ($p->booking_id ?? $p->id)),
                    $p->guest?->guest_name ? (($p->guest->title?->name ? $p->guest->title->name . ' ' : '') . $p->guest->guest_name) : 'Guest',
                    $p->booking?->room?->room_number ? ('R' . $p->booking->room->room_number) : '-',
                    $p->payment_type ?: 'Payment',
                    $p->paymentMode?->name ?? 'Cash',
                    (float) $p->amount,
                    $p->payment_remarks ?: '-',
                ])->all();

                $ledgerRows = array_map(fn ($bl) => [
                    $bl['booking_number'] ?? '-',
                    $bl['folio_number'] ?? '-',
                    $bl['guest_name'] ?? 'Guest',
                    $bl['room_number'] ?? '-',
                    $bl['checkin_date'] ?? '-',
                    $bl['checkout_date'] ?? '-',
                    $bl['status'] ?? '-',
                    (float) ($bl['room_charges'] ?? 0),
                    (float) ($bl['food_charges'] ?? 0),
                    (float) ($bl['extra_services_only_charges'] ?? 0),
                    (float) ($bl['grand_total_bill'] ?? 0),
                    (float) ($bl['paid_amount'] ?? 0),
                    (float) ($bl['remaining_amount'] ?? 0),
                ], $bookingLedgers);

                return \App\Support\ExcelExportHelper::downloadXls(
                    'night_audit_all_' . date('Ymd_His') . '.xlsx',
                    'HOTEL SAGAR SONNET - NIGHT AUDIT (ALL TIME)',
                    'Scope: All Time History',
                    [
                        [
                            'heading' => '1. Completed Night Audits History',
                            'headers' => ['Audit Date', 'Auditor', 'Total Rooms', 'Occupied', 'Occupancy %', 'Room Revenue', 'Food Revenue', 'Tax', 'Discount', 'Total Revenue', 'Total Payments', 'Status', 'Completed At'],
                            'rows' => $auditRows,
                        ],
                        [
                            'heading' => '2. All Guest & Room Ledgers',
                            'headers' => ['Booking #', 'Folio #', 'Guest', 'Room', 'Check-In', 'Check-Out', 'Status', 'Room Charges', 'Food Charges', 'Extra Services', 'Grand Bill', 'Paid', 'Due'],
                            'rows' => $ledgerRows,
                        ],
                        [
                            'heading' => '3. All Front Office Payments',
                            'headers' => ['Date', 'Booking #', 'Guest', 'Room', 'Type', 'Mode', 'Amount (INR)', 'Remarks'],
                            'rows' => $payRows,
                        ],
                    ]
                );
            }

            $summaryRows = [
                ['Period', $filterLabel],
                ['Audit Status', $existingAudit ? 'Completed' : 'Pending'],
                ['Total Rooms', (int) $totalRoomsCount],
                ['Occupied Rooms', (int) $occupiedRoomsCount],
                ['Vacant Rooms', (int) $vacantRoomsCount],
                ['Occupancy Rate (%)', (float) $occupancyRate],
                ['ADR (Average Daily Rate)', (float) $adr],
                ['RevPAR', (float) $revpar],
                ['Room Revenue (INR)', (float) $dailyRoomRevenue],
                ['Food Revenue (INR)', (float) $dailyFoodRevenue],
                ['Tax Amount (INR)', (float) $dailyTaxAmount],
                ['Discount Amount (INR)', (float) $dailyDiscountAmount],
                ['Total Revenue (INR)', (float) $totalDailyRevenue],
                ['Total Payments Collected (INR)', (float) $totalPayments],
                ['Cash Collection (INR)', (float) $cashCollection],
                ['UPI Collection (INR)', (float) $upiCollection],
                ['Card Collection (INR)', (float) $cardCollection],
                ['Bank Collection (INR)', (float) $bankCollection],
                ['Other Collection (INR)', (float) $otherCollection],
                ['Kitchen Inward Stock Cost (INR)', (float) $totalInwardAmount],
            ];

            $ledgerRows = array_map(fn ($bl) => [
                $bl['booking_number'] ?? '-',
                $bl['folio_number'] ?? '-',
                $bl['guest_name'] ?? 'Guest',
                $bl['room_number'] ?? '-',
                $bl['checkin_date'] ?? '-',
                $bl['checkout_date'] ?? '-',
                $bl['status'] ?? '-',
                (float) ($bl['room_charges'] ?? 0),
                (float) ($bl['food_charges'] ?? 0),
                (float) ($bl['extra_services_only_charges'] ?? 0),
                (float) ($bl['grand_total_bill'] ?? 0),
                (float) ($bl['paid_amount'] ?? 0),
                (float) ($bl['remaining_amount'] ?? 0),
            ], $bookingLedgers);

            $payRows = $paymentsList->map(fn ($p) => [
                $p->created_at ? $p->created_at->format('d M Y, h:i A') : '-',
                $p->booking?->reserve_id ?: ('#BK-' . ($p->booking_id ?? $p->id)),
                $p->guest?->guest_name ? (($p->guest->title?->name ? $p->guest->title->name . ' ' : '') . $p->guest->guest_name) : 'Guest',
                $p->booking?->room?->room_number ? ('R' . $p->booking->room->room_number) : '-',
                $p->payment_type ?: 'Payment',
                $p->paymentMode?->name ?? 'Cash',
                (float) $p->amount,
                $p->payment_remarks ?: '-',
            ])->all();

            $inwardRows = $inwardStockMovements->map(fn ($sm) => [
                $sm->created_at ? $sm->created_at->format('d M Y, h:i A') : '-',
                $sm->posItem?->name ?? ($sm->item?->name ?? 'Ingredient'),
                (int) $sm->quantity,
                (float) ($sm->unit_cost ?? 0),
                (float) ($sm->total_cost ?? 0),
                $sm->reference_no ?: '-',
                $sm->remarks ?: '-',
            ])->all();

            $companyRows = [];
            foreach ($bookingLedgers as $bl) {
                if (empty($bl['is_company'])) {
                    continue;
                }
                $remVal = (float) ($bl['remaining_amount'] ?? 0);
                $isSet = !empty($bl['is_settled']) || $remVal <= 0.01;
                $companyRows[] = [
                    $bl['company_name'] ?? '-',
                    $bl['booking_number'] ?? '-',
                    $bl['folio_number'] ?? '-',
                    $bl['guest_name'] ?? 'Guest',
                    $bl['room_number'] ?? '-',
                    $bl['checkin_date'] ?? '-',
                    $bl['checkout_date'] ?? '-',
                    $bl['status'] ?? '-',
                    (float) ($bl['grand_total_bill'] ?? 0),
                    (float) ($bl['paid_amount'] ?? 0),
                    $remVal,
                    $isSet ? 'Settled' : 'Unsettled',
                ];
            }

            $fileSlug = $filterMode === 'range' ? "{$fromDate}_to_{$toDate}" : ($filterMode === 'all' ? 'all' : $selectedDate);

            if ($request->query('scope') === 'company') {
                return \App\Support\ExcelExportHelper::downloadXls(
                    "night_audit_company_{$fileSlug}.xlsx",
                    'HOTEL SAGAR SONNET — COMPANY SETTLED & UNSETTLED',
                    'Period: ' . $filterLabel,
                    [[
                        'heading' => 'Company Settled & Unsettled (' . count($companyRows) . ' records)',
                        'headers' => ['Company Name', 'Booking #', 'Folio #', 'Guest', 'Room', 'Check-In', 'Check-Out', 'Stay Status', 'Grand Bill', 'Paid', 'Due', 'Settlement'],
                        'rows' => $companyRows,
                    ]]
                );
            }

            return \App\Support\ExcelExportHelper::downloadXls(
                "night_audit_{$fileSlug}.xlsx",
                'HOTEL SAGAR SONNET - NIGHT AUDIT REPORT',
                'Period: ' . $filterLabel,
                [
                    [
                        'heading' => '1. Night Audit Summary & Revenue',
                        'headers' => ['Metric', 'Value'],
                        'rows' => $summaryRows,
                    ],
                    [
                        'heading' => '2. Guest & Room Ledgers',
                        'headers' => ['Booking #', 'Folio #', 'Guest', 'Room', 'Check-In', 'Check-Out', 'Status', 'Room Charges', 'Food Charges', 'Extra Services', 'Grand Bill', 'Paid', 'Due'],
                        'rows' => $ledgerRows,
                    ],
                    [
                        'heading' => '3. Payments Collected',
                        'headers' => ['Time', 'Booking #', 'Guest', 'Room', 'Type', 'Mode', 'Amount (INR)', 'Remarks'],
                        'rows' => $payRows,
                    ],
                    [
                        'heading' => '4. Kitchen Stock Inward Purchases',
                        'headers' => ['Time', 'Item', 'Qty', 'Unit Cost', 'Total Cost', 'Ref #', 'Remarks'],
                        'rows' => $inwardRows,
                    ],
                    [
                        'heading' => '5. Company Settled & Unsettled (' . count($companyRows) . ' records)',
                        'headers' => ['Company Name', 'Booking #', 'Folio #', 'Guest', 'Room', 'Check-In', 'Check-Out', 'Stay Status', 'Grand Bill', 'Paid', 'Due', 'Settlement'],
                        'rows' => $companyRows,
                    ],
                ]
            );
        }

        return view('frontoffice.nightaudit.index', compact(
            'selectedDate',
            'filterMode',
            'fromDate',
            'toDate',
            'filterLabel',
            'today',
            'isToday',
            'prevDate',
            'nextDate',
            'existingAudit',
            'totalPayments',
            'advancePayments',
            'settlementPayments',
            'runningPayments',
            'paymentsList',
            'banquetPayments',
            'modeBreakdown',
            'cashCollection',
            'upiCollection',
            'cardCollection',
            'bankCollection',
            'otherCollection',
            'totalRoomsCount',
            'occupiedRoomsCount',
            'vacantRoomsCount',
            'maintenanceRoomsCount',
            'dirtyRoomsCount',
            'cleanRoomsCount',
            'occupancyRate',
            'adr',
            'revpar',
            'dailyRoomRevenue',
            'dailyFoodRevenue',
            'dailyTaxAmount',
            'dailyDiscountAmount',
            'totalDailyRevenue',
            'mealPlanCounts',
            'mealPlansList',
            'arrivalsCount',
            'checkedInArrivalsCount',
            'pendingArrivalsCount',
            'departuresCount',
            'completedCheckoutsCount',
            'pendingDeparturesCount',
            'inHouseGuestsCount',
            'inHouseBookings',
            'checklist',
            'pastAudits',
            'allRooms',
            'occupiedRooms',
            'occupiedRoomIds',
            'activeBookingsByRoom',
            'activeBookingsGroupedByRoom',
            'activeMaintenanceRooms',
            'todayHousekeepingHistories',
            'todayOperationalHistories',
            'todayAllBookings',
            'bookingLedgers',
            'totalRoomChargesAll',
            'totalExtraChargesAll',
            'totalGrandBillAll',
            'totalPaidAll',
            'totalRemainingAll',
            'totalBookingsBill',
            'totalUnsettledAmount',
            'totalSettledAmount',
            'unsettledBookingsCount',
            'settledBookingsCount',
            'inwardStockMovements',
            'totalInwardAmount',
            'activeDiningKotsCount',
            'activeDiningTablesCount',
            'activeDiningTotal',
            'activeDiningKots'
        ));
    }

    public function complete(Request $request)
    {
        $validated = $request->validate([
            'audit_date' => 'required|date',
            'remarks' => 'nullable|string|max:1000',
            'auditor_name' => 'nullable|string|max:100',
        ]);

        $today = Carbon::today()->format('Y-m-d');
        $auditDate = Carbon::parse($validated['audit_date'])->toDateString();

        // 1. Audit can only be performed and stored for today's date (not past, not future)
        if ($auditDate !== $today) {
            return response()->json([
                'success' => false,
                'error' => 'Night audit can only be performed and stored for today (' . Carbon::parse($today)->format('d M Y') . '). Past and future dates cannot be audited.'
            ], 422);
        }

        // Check if an existing audit exists for today (re-audit will update it)
        $existingAudit = NightAudit::whereDate('audit_date', $today)->first();

        $auditorName = $validated['auditor_name'] ?? (Auth::user()?->name ?? 'Front Office Night Auditor');
        $auditorId = Auth::id() ?? null;

        DB::beginTransaction();
        try {
            // 1. Detailed Payments List
            $payments = Payment::where(function($q) use ($auditDate) {
                $q->whereDate('payment_date', $auditDate)
                  ->orWhere(function($sub) use ($auditDate) {
                      $sub->whereNull('payment_date')
                          ->whereDate('created_at', $auditDate);
                  });
            })->with(['paymentMode', 'booking.guest.title', 'booking.room'])->get();

            $totalPayments = (float)$payments->sum('amount');
            $advancePayments = (float)$payments->where('payment_type', 'Advance')->sum('amount');
            $settlementPayments = (float)$payments->where('payment_type', 'Settlement')->sum('amount');

            $cash = 0; $upi = 0; $card = 0; $bank = 0; $other = 0;
            foreach ($payments as $p) {
                $m = strtolower($p->paymentMode?->name ?? '');
                $amt = (float)$p->amount;
                if (str_contains($m, 'cash')) $cash += $amt;
                elseif (str_contains($m, 'upi') || str_contains($m, 'gpay') || str_contains($m, 'paytm') || str_contains($m, 'phonepe')) $upi += $amt;
                elseif (str_contains($m, 'card') || str_contains($m, 'pos')) $card += $amt;
                elseif (str_contains($m, 'bank') || str_contains($m, 'neft') || str_contains($m, 'rtgs')) $bank += $amt;
                else $other += $amt;
            }

            $paymentsListItems = $payments->map(function($p) {
                $b = $p->booking;
                $totalBill = (float)($b ? ($b->payable_amount > 0 ? $b->payable_amount : ($b->total_amount > 0 ? $b->total_amount : $p->amount)) : $p->amount);
                $paid = (float)($b && $b->payments ? $b->payments->sum('amount') : $p->amount);
                if ($paid <= 0 && $b && (float)$b->advance_amount > 0) {
                    $paid = (float)$b->advance_amount;
                }
                $rem = max(0, round($totalBill - $paid, 2));
                $guestName = $b ? (($b->guest?->title?->name ? $b->guest->title->name . ' ' : '') . ($b->guest?->guest_name ?? 'Guest')) : '-';
                $roomNum = $b && $b->room ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($b->room->room_number))) : '-';
                $folioNum = $b ? ($b->primary_booking_id ?: '#BK-' . $b->id) : '-';

                return [
                    'id' => $p->id,
                    'time' => $p->payment_time ? Carbon::parse($p->payment_time)->format('h:i A') : ($p->created_at ? $p->created_at->format('h:i A') : '-'),
                    'guest_name' => $guestName,
                    'room_number' => $roomNum,
                    'settle_number' => $folioNum,
                    'folio_number' => $folioNum,
                    'total_bill' => $totalBill,
                    'paid_amount' => $paid,
                    'remaining_amount' => $rem,
                    'is_settled' => ($rem <= 0.01),
                    'mode' => $p->paymentMode?->name ?? 'Cash',
                    'type' => $p->payment_type,
                    'amount' => (float)$p->amount,
                ];
            })->values()->all();

            // 1b. Direct Settled POS Payments (Bills only - exclude running KOTs)
            $posTakeaways = \App\Models\PosOrder::with(['items', 'tableManage', 'booking.guest', 'room'])
                ->whereDate('created_at', $auditDate)
                ->where('is_kot', false)
                ->where('status', '!=', 'Cancelled')
                ->whereNotIn('billing_type', ['Charged to Room Folio', 'Pending Settlement'])
                ->where('payment_status', 'Paid')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($posTakeaways as $pwi) {
                $amt = (float)$pwi->total_amount;
                $totalPayments += $amt;
                if (in_array(strtolower((string)$pwi->billing_type), ['cash paid', 'cash'], true)) {
                    $cash += $amt;
                } else {
                    $upi += $amt;
                }

                $tableLabel = !empty($pwi->table_number) ? $pwi->table_number : null;
                $custName = $pwi->customer_name ?: ($tableLabel ? "{$tableLabel} Guest" : 'Restaurant Customer');
                $custPhone = $pwi->customer_phone ? ' (' . $pwi->customer_phone . ')' : '';
                $modeDesc = in_array(strtolower((string)$pwi->billing_type), ['cash paid', 'cash'], true)
                    ? 'Cash'
                    : ($pwi->billing_type === 'Digital UPI / Card Paid' ? 'UPI / Card' : ($pwi->billing_type ?: 'Paid'));
                $orderTypeDesc = $pwi->order_type === 'Table Dine-in'
                    ? ($tableLabel ? "Table Dine-in [{$tableLabel}]" : 'Table Dine-in')
                    : ($pwi->order_type === 'Room Dining' ? "Room Dining [Room {$pwi->room_number}]" : ($tableLabel ? "Takeaway [{$tableLabel}]" : 'Takeaway POS'));

                $paymentsListItems[] = [
                    'id' => 'pos_' . $pwi->id,
                    'time' => $pwi->created_at ? $pwi->created_at->format('h:i A') : '-',
                    'guest_name' => $custName . $custPhone . ' [' . ($tableLabel ?: $pwi->order_type) . ']',
                    'room_number' => $pwi->room_number ? 'Room ' . $pwi->room_number : ($tableLabel ?: '-'),
                    'settle_number' => $pwi->order_number,
                    'folio_number' => $pwi->order_number,
                    'total_bill' => (float)$pwi->total_amount,
                    'paid_amount' => (float)$pwi->total_amount,
                    'remaining_amount' => 0.00,
                    'is_settled' => true,
                    'mode' => $modeDesc,
                    'type' => $orderTypeDesc,
                    'amount' => (float)$pwi->total_amount,
                ];
            }

            // 2. Room metrics & Occupied Rooms List
            $allRoomsList = Room::with(['categoryRelation', 'floorRelation', 'beddingConfigRelation', 'operationalHistories.operationalStatus', 'housekeepingHistories.housekeepingStatus'])->get();
            $totalRooms = $allRoomsList->count();

            $activeBookings = Booking::with(['guest.title', 'room.categoryRelation', 'plan', 'payments'])
                ->where(function($q) use ($auditDate) {
                    $q->where(function($sub) use ($auditDate) {
                        $sub->whereDate('checkin_date', '<=', $auditDate)
                            ->orWhere(function($sub2) use ($auditDate) {
                                $sub2->whereNull('checkin_date')->whereDate('reserve_date', '<=', $auditDate);
                            });
                    })
                    ->where(function($co) use ($auditDate) {
                        $co->whereDate('checkout_date', '>=', $auditDate)
                           ->orWhereNull('checkout_date');
                    });
                })
                ->whereNotIn('status', ['Cancelled', 'Checked Out'])
                ->get();

            $activeBookingsByRoom = $activeBookings->keyBy('room_id');
            $activeMaintRoomIds = RoomMaintenance::where('status', 'In Progress')->pluck('room_id')->toArray();
            $maintenanceRooms = count(array_unique($activeMaintRoomIds));

            $occupiedRoomsList = [];
            foreach ($allRoomsList as $rm) {
                $isMaint = in_array($rm->id, $activeMaintRoomIds);
                $activeB = $activeBookingsByRoom->get($rm->id);
                if ($activeB && !$isMaint) {
                    $latestHk = $rm->housekeepingHistories ? $rm->housekeepingHistories->sortByDesc('id')->first() : null;
                    $hkName = $latestHk?->housekeepingStatus?->name ?? ($latestHk?->housekeepingState?->name ?? 'Clean');

                    $latestOp = $rm->operationalHistories ? $rm->operationalHistories->sortByDesc('id')->first() : null;
                    $opName = $latestOp?->operationalStatus?->name ?? 'Active';

                    $n = max(1, (int)$activeB->total_nights);
                    $dayRate = (float)($activeB->room_rate ?: ($activeB->total_amount / $n));

                    $occupiedRoomsList[] = [
                        'room_id' => $rm->id,
                        'room_number' => 'R' . preg_replace('/^r[-_\s]?/i', '', trim($rm->room_number)),
                        'category' => $rm->categoryRelation?->name ?? 'Standard',
                        'floor' => 'Floor ' . ($rm->floorRelation?->floor ?? '1'),
                        'guest_name' => ($activeB->guest?->title?->name ? $activeB->guest->title->name . ' ' : '') . ($activeB->guest?->guest_name ?? 'Guest'),
                        'settle_number' => $activeB->primary_booking_id ?: '#BK-' . $activeB->id,
                        'folio_number' => $activeB->primary_booking_id ?: '#BK-' . $activeB->id,
                        'checkin_date' => $activeB->reserve_date ? Carbon::parse($activeB->reserve_date)->format('d M Y') : '-',
                        'checkout_date' => $activeB->checkout_date ? Carbon::parse($activeB->checkout_date)->format('d M Y') : '-',
                        'operational_status' => $opName,
                        'housekeeping_status' => $hkName,
                        'day_rate' => $dayRate,
                    ];
                }
            }

            $occupiedRooms = count($occupiedRoomsList);
            $vacantRooms = max(0, $totalRooms - $occupiedRooms - $maintenanceRooms);
            $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 2) : 0.00;

            // 3. Room and Food Revenues (synced with editable room_rate, plan_price, plan_discount_amount & gst_type)
            $roomRev = 0; $foodRev = 0; $taxRev = 0; $discRev = 0; $totalRev = 0;
            $ep = 0; $cp = 0; $map = 0; $ap = 0;

            foreach ($activeBookings as $b) {
                $n = max(1, (int)$b->total_nights);
                $rDay = (float)($b->room_rate > 0 ? $b->room_rate : ($b->total_amount / $n));
                $fDay = (float)($b->plan_price !== null ? $b->plan_price : ($b->plan?->price ?? 0));
                $tDay = (float)($b->gst_amount / $n);
                $dDay = (float)(($b->discount_amount + ($b->plan_discount_amount ?? 0)) / $n);

                $roomRev += $rDay;
                $foodRev += $fDay;
                $taxRev += $tDay;
                $discRev += $dDay;

                if ((float)$b->payable_amount > 0) {
                    $totalRev += (float)($b->payable_amount / $n);
                } else {
                    $isInclusive = ($b->gst_type === 'inclusive');
                    $totalRev += ($isInclusive
                        ? ($rDay + $fDay - $dDay)
                        : ($rDay + $fDay + $tDay - $dDay));
                }

                $planName = strtoupper($b->plan_name ?: ($b->plan?->plan_name ?? ''));
                if (str_contains($planName, 'AP') || str_contains($planName, 'AMERICAN')) $ap++;
                elseif (str_contains($planName, 'MAP')) $map++;
                elseif (str_contains($planName, 'CP') || str_contains($planName, 'BREAKFAST')) $cp++;
                else $ep++;
            }

            $roomRev = round($roomRev, 2);
            $foodRev = round($foodRev, 2);
            $taxRev = round($taxRev, 2);
            $discRev = round($discRev, 2);
            $totalRev = round($totalRev, 2);
            $adr = $occupiedRooms > 0 ? round($roomRev / $occupiedRooms, 2) : 0.00;
            $revpar = $totalRooms > 0 ? round($roomRev / $totalRooms, 2) : 0.00;

            // 4. Housekeeping History List
            $hkHistories = RoomHousekeepingHistory::with(['room.categoryRelation', 'room.floorRelation', 'housekeepingStatus'])
                ->where(function($q) use ($auditDate) {
                    $q->whereDate('created_at', $auditDate)
                      ->orWhereDate('start_time', $auditDate)
                      ->orWhereDate('completion_time', $auditDate);
                })
                ->orderBy('id', 'desc')
                ->get();

            $hkHistoriesList = $hkHistories->map(function($hk) {
                return [
                    'id' => $hk->id,
                    'time' => $hk->created_at ? $hk->created_at->format('h:i A') : '-',
                    'date' => $hk->created_at ? $hk->created_at->format('d M Y') : '-',
                    'room_number' => $hk->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($hk->room->room_number))) : ('Room #' . $hk->room_id),
                    'category' => $hk->room?->categoryRelation?->name ?? 'Standard',
                    'floor' => 'Floor ' . ($hk->room?->floorRelation?->floor ?? '1'),
                    'housekeeping_status' => $hk->housekeepingStatus?->name ?? 'Clean',
                    'status' => ucfirst($hk->status ?? 'Complete'),
                    'start_time' => $hk->start_time ? Carbon::parse($hk->start_time)->format('h:i A') : '-',
                    'completion_time' => $hk->completion_time ? Carbon::parse($hk->completion_time)->format('h:i A') : '-',
                ];
            })->values()->all();

            // 5. Operational History List
            $opHistories = RoomOperationalHistory::with(['room.categoryRelation', 'room.floorRelation', 'operationalStatus'])
                ->whereDate('created_at', $auditDate)
                ->orderBy('id', 'desc')
                ->get();

            $opHistoriesList = $opHistories->map(function($op) {
                return [
                    'id' => $op->id,
                    'time' => $op->created_at ? $op->created_at->format('h:i A') : '-',
                    'date' => $op->created_at ? $op->created_at->format('d M Y') : '-',
                    'room_number' => $op->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($op->room->room_number))) : ('Room #' . $op->room_id),
                    'category' => $op->room?->categoryRelation?->name ?? 'Standard',
                    'floor' => 'Floor ' . ($op->room?->floorRelation?->floor ?? '1'),
                    'operational_status' => $op->operationalStatus?->name ?? 'Active',
                    'room_status' => $op->room?->status ?? 'Active',
                ];
            })->values()->all();

            // 6. Movements & Today All Guests List
            $arrivals = Booking::where(function($q) use ($auditDate) {
                $q->whereDate('checkin_date', $auditDate)
                  ->orWhere(function($sub) use ($auditDate) {
                      $sub->whereNull('checkin_date')->whereDate('reserve_date', $auditDate);
                  });
            })->where('status', '!=', 'Cancelled')->count();
            $departures = Booking::whereDate('checkout_date', $auditDate)->count();
            $inhouse = Booking::whereIn('status', ['Checked In', 'Stay Over', 'Arrived'])->count();
            $pendingArr = Booking::where(function($q) use ($auditDate) {
                $q->whereDate('checkin_date', $auditDate)
                  ->orWhere(function($sub) use ($auditDate) {
                      $sub->whereNull('checkin_date')->whereDate('reserve_date', $auditDate);
                  });
            })->whereIn('status', ['Confirmed', 'Arrived'])->count();
            $pendingDep = Booking::whereDate('checkout_date', '<=', $auditDate)->whereNotIn('status', ['Checked Out', 'Cancelled'])->count();

            $todayGuestsQuery = Booking::with([
                'guest.title',
                'room.categoryRelation',
                'room.floorRelation',
                'plan',
                'payments',
                'primaryBooking.payments'
            ])
            ->where(function($q) use ($auditDate) {
                $q->where(function($sub) use ($auditDate) {
                    $sub->whereDate('reserve_date', '<=', $auditDate)
                        ->whereDate('checkout_date', '>=', $auditDate);
                })
                ->orWhereDate('reserve_date', $auditDate)
                ->orWhereDate('checkin_date', $auditDate)
                ->orWhereDate('checkout_date', $auditDate);
            })
            ->whereNotIn('status', ['Cancelled'])
            ->orderBy('id', 'desc')
            ->get();

            $ledgerData = $this->getBookingLedgers($auditDate);
            $guestsList = $ledgerData['bookingLedgers'];
            $totalBookingsBill = $ledgerData['totalGrandBill'];
            $totalUnsettledAmount = $ledgerData['totalRemaining'];
            $unsettledBookingsCount = $ledgerData['unsettledCount'];
            $settledBookingsCount = $ledgerData['settledCount'];
            $accurateTotalBill = $totalBookingsBill > 0 ? $totalBookingsBill : $totalRev;

            // 7. Store Incoming Stock (Inward Purchases) with amount (total_cost > 0)
            $inwardStockQuery = \App\Models\StoreMovement::with(['posItem', 'item'])
                ->where('type', 'IN')
                ->whereDate('created_at', $auditDate)
                ->whereNotNull('total_cost')
                ->where('total_cost', '>', 0)
                ->orderBy('id', 'desc');

            $inwardStockRecords = $inwardStockQuery->get();
            $totalInwardAmount = (float)$inwardStockRecords->sum('total_cost');

            $inwardStockList = $inwardStockRecords->map(function($m) {
                $itemName = $m->posItem?->name ?? ($m->item?->name ?? 'Kitchen Provision');
                return [
                    'id' => $m->id,
                    'time' => $m->created_at ? $m->created_at->format('h:i A') : '-',
                    'date' => $m->created_at ? $m->created_at->format('d M Y') : '-',
                    'item_name' => $itemName,
                    'reference_no' => $m->reference_no ?: '-',
                    'quantity' => (int)$m->quantity,
                    'unit_cost' => $m->unit_cost ? (float)$m->unit_cost : null,
                    'total_cost' => (float)$m->total_cost,
                    'remarks' => $m->remarks ?: '-',
                    'performed_by' => $m->performed_by ?: '-',
                    'department' => $m->issued_to_department ?: 'Kitchen Store',
                ];
            })->values()->all();

            $ledgerData = $this->getBookingLedgers($auditDate);

            $extraServicesList = \App\Models\RoomServiceOrder::with(['items', 'room', 'booking.guest'])
                ->whereDate('created_at', $auditDate)
                ->orderBy('id', 'asc')
                ->get()
                ->map(function ($srv) {
                    return [
                        'id' => $srv->id,
                        'order_number' => $srv->order_number,
                        'room_number' => $srv->room_number ?: ($srv->room?->room_number ?? '-'),
                        'guest_name' => $srv->guest_name ?: ($srv->booking?->guest?->guest_name ?? '-'),
                        'items_count' => $srv->items ? $srv->items->count() : 0,
                        'subtotal' => (float)$srv->subtotal,
                        'tax_amount' => (float)$srv->tax_amount,
                        'total_amount' => (float)$srv->total_amount,
                        'payment_status' => $srv->payment_status,
                        'order_status' => $srv->order_status,
                    ];
                })->values()->all();

            $posBillsList = \App\Models\PosOrder::with(['items', 'tableManage', 'room'])
                ->whereDate('created_at', $auditDate)
                ->where('is_kot', false)
                ->where('status', '!=', 'Cancelled')
                ->orderBy('id', 'asc')
                ->get()
                ->map(function ($po) {
                    return [
                        'id' => $po->id,
                        'order_number' => $po->order_number,
                        'order_type' => $po->order_type,
                        'table_or_room' => $po->room_number ?: ($po->table_number ?: '-'),
                        'customer_name' => $po->customer_name ?: 'Walk-in',
                        'billing_type' => $po->billing_type,
                        'payment_status' => $po->payment_status,
                        'total_amount' => (float)$po->total_amount,
                    ];
                })->values()->all();

            // Prepare complete comprehensive JSON snapshot
            $snapshot = [
                'audit_date' => $auditDate,
                'completed_at' => now()->toIso8601String(),
                'auditor_name' => $auditorName,
                'summary' => [
                    'total_payments' => $totalPayments,
                    'advance_payments' => $advancePayments,
                    'settlement_payments' => $settlementPayments,
                    'cash_collection' => $cash,
                    'upi_collection' => $upi,
                    'card_collection' => $card,
                    'bank_collection' => $bank,
                    'other_collection' => $other,
                    'room_revenue' => $accurateTotalBill,
                    'food_revenue' => $foodRev,
                    'tax_amount' => $taxRev,
                    'discount_amount' => $discRev,
                    'total_revenue' => $accurateTotalBill,
                    'total_rooms' => $totalRooms,
                    'occupied_rooms' => $occupiedRooms,
                    'vacant_rooms' => $vacantRooms,
                    'maintenance_rooms' => $maintenanceRooms,
                    'occupancy_rate' => $occupancyRate,
                    'adr' => $adr,
                    'revpar' => $revpar,
                    'total_unsettled_amount' => $totalUnsettledAmount,
                    'unsettled_bookings_count' => $unsettledBookingsCount,
                    'settled_bookings_count' => $settledBookingsCount,
                    'arrivals_count' => $arrivals,
                    'departures_count' => $departures,
                    'inhouse_guests_count' => $inhouse,
                    'pending_arrivals' => $pendingArr,
                    'pending_departures' => $pendingDep,
                    'total_inward_amount' => $totalInwardAmount,
                    'inward_stock_count' => count($inwardStockList),
                ],
                'payments_list' => $paymentsListItems,
                'occupied_rooms' => $occupiedRoomsList,
                'housekeeping_histories' => $hkHistoriesList,
                'operational_histories' => $opHistoriesList,
                'guests_list' => $guestsList,
                'inward_stock' => $inwardStockList,
                'total_inward_amount' => $totalInwardAmount,
                'booking_ledgers' => $ledgerData['bookingLedgers'],
                'total_grand_bill' => $ledgerData['totalGrandBill'],
                'total_unsettled_amount' => $ledgerData['totalRemaining'],
                'total_settled_amount' => $ledgerData['totalPaid'],
                'unsettled_count' => $ledgerData['unsettledCount'],
                'settled_count' => $ledgerData['settledCount'],
                'extra_services' => $extraServicesList,
                'pos_bills' => $posBillsList,
                'unsettled_summary' => [
                    'total_unsettled_amount' => $totalUnsettledAmount,
                    'unsettled_bookings_count' => $unsettledBookingsCount,
                    'settled_bookings_count' => $settledBookingsCount,
                ],
            ];

            $auditPayload = [
                'completed_at' => now(),
                'auditor_id' => $auditorId,
                'auditor_name' => $auditorName,
                'status' => 'Completed',
                'total_payments' => $totalPayments,
                'advance_payments' => $advancePayments,
                'settlement_payments' => $settlementPayments,
                'cash_collection' => $cash,
                'upi_collection' => $upi,
                'card_collection' => $card,
                'bank_collection' => $bank,
                'other_collection' => $other,
                'room_revenue' => $accurateTotalBill,
                'food_revenue' => $foodRev,
                'tax_amount' => $taxRev,
                'discount_amount' => $discRev,
                'total_revenue' => $accurateTotalBill,
                'total_rooms' => $totalRooms,
                'occupied_rooms' => $occupiedRooms,
                'vacant_rooms' => $vacantRooms,
                'maintenance_rooms' => $maintenanceRooms,
                'dirty_rooms' => 0,
                'clean_rooms' => 0,
                'occupancy_rate' => $occupancyRate,
                'adr' => $adr,
                'revpar' => $revpar,
                'arrivals_count' => $arrivals,
                'departures_count' => $departures,
                'inhouse_guests_count' => $inhouse,
                'stay_over_count' => 0,
                'cancelled_count' => 0,
                'pending_arrivals' => $pendingArr,
                'pending_departures' => $pendingDep,
                'ep_plan_count' => $ep,
                'cp_plan_count' => $cp,
                'map_plan_count' => $map,
                'ap_plan_count' => $ap,
                'remarks' => $validated['remarks'] ?? null,
                'audit_snapshot' => $snapshot,
            ];

            // Store or update NightAudit record (re-audit support)
            $nightAudit = NightAudit::updateOrCreate(
                ['audit_date' => $auditDate],
                $auditPayload
            );

            DB::commit();

            \App\Services\StaffLogService::record('settlement', "Completed Night Audit ({$auditDate})", [
                'reference_no' => 'NA-' . $auditDate,
                'amount'       => $accurateTotalBill,
                'details'      => "Collections ₹" . number_format($totalPayments, 2) . " | Occupancy {$occupancyRate}%",
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Night Audit for ' . Carbon::parse($auditDate)->format('d M Y') . ' has been updated & re-audited successfully!',
                'audit' => $nightAudit
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Failed to complete Night Audit: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getReport($id)
    {
        $audit = NightAudit::with('auditor')->findOrFail($id);

        return response()->json([
            'success' => true,
            'audit' => $audit
        ]);
    }

    /**
     * Build comprehensive Booking-wise Ledgers grouped by Reservation / Booking Number with Room Services
     */
    public function getBookingLedgers($fromDate, $toDate = null, bool $isAll = false): array
    {
        $toDate = $toDate ?: $fromDate;
        $todayActiveBookings = Booking::with([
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
            'additionalBookings.room.floorRelation',
            'additionalBookings.payments.paymentMode',
            'additionalBookings.settlements.paymentMode',
            'primaryBooking.guest.title',
            'primaryBooking.company',
            'primaryBooking.registrationType',
            'primaryBooking.room.categoryRelation',
            'primaryBooking.room.floorRelation',
            'primaryBooking.payments.paymentMode',
            'primaryBooking.settlements.paymentMode',
            'primaryBooking.additionalBookings.guest.title',
            'primaryBooking.additionalBookings.room.categoryRelation',
            'primaryBooking.additionalBookings.room.floorRelation',
        ])
        ->when(!$isAll, function ($q) use ($fromDate, $toDate) {
            $q->where(function ($sub) use ($fromDate, $toDate) {
                $sub->where(function ($stay) use ($fromDate, $toDate) {
                    $stay->whereDate('reserve_date', '<=', $toDate)
                         ->whereDate('checkout_date', '>=', $fromDate);
                })
                ->orWhere(function ($r) use ($fromDate, $toDate) {
                    $r->whereDate('reserve_date', '>=', $fromDate)->whereDate('reserve_date', '<=', $toDate);
                })
                ->orWhere(function ($c) use ($fromDate, $toDate) {
                    $c->whereDate('checkin_date', '>=', $fromDate)->whereDate('checkin_date', '<=', $toDate);
                })
                ->orWhere(function ($co) use ($fromDate, $toDate) {
                    $co->whereDate('checkout_date', '>=', $fromDate)->whereDate('checkout_date', '<=', $toDate);
                });
            });
        })
        ->whereNotIn('status', ['Cancelled'])
        ->orderBy('id', 'desc')
        ->get();

        $reservationGroups = [];
        foreach ($todayActiveBookings as $b) {
            $isAddl = !empty($b->primary_booking_id);
            $master = ($isAddl && $b->primaryBooking) ? $b->primaryBooking : $b;
            $masterId = $master->id;

            if (!isset($reservationGroups[$masterId])) {
                $reservationGroups[$masterId] = [
                    'master' => $master,
                    'bookings' => collect(),
                ];
            }
            $reservationGroups[$masterId]['bookings']->push($b);
        }

        $bookingLedgers = [];
        $totalRoomChargesAll = 0;
        $totalExtraChargesAll = 0;
        $totalGrandBillAll = 0;
        $totalPaidAll = 0;
        $totalRemainingAll = 0;
        $unsettledBookingsCount = 0;
        $settledBookingsCount = 0;

        foreach ($reservationGroups as $mId => $group) {
            $master = $group['master'];
            $allResBookings = collect([$master])
                ->concat($master->additionalBookings ?? collect())
                ->concat($group['bookings'])
                ->unique('id');
            $allResBookingIds = $allResBookings->pluck('id')->filter()->all();

            $roomsMap = [];
            foreach ($allResBookings as $resB) {
                if ($resB->room) {
                    $rNum = 'R' . preg_replace('/^r[-_\s]?/i', '', trim($resB->room->room_number));
                    $fl = $resB->room->floorRelation?->floor ?? ($resB->room->floor ?? '1');
                    $cat = $resB->room->categoryRelation?->name ?? ($resB->room->category ?? 'Standard');
                    $roomsMap[$resB->room->id] = [
                        'room_id' => $resB->room->id,
                        'room_number' => $rNum,
                        'floor' => (string)$fl,
                        'category' => $cat,
                        'label' => "{$rNum} (Floor {$fl})",
                    ];
                }
            }
            if (empty($roomsMap)) {
                $roomsMap[] = [
                    'room_id' => null,
                    'room_number' => 'Unassigned',
                    'floor' => '1',
                    'category' => 'Standard',
                    'label' => 'Unassigned',
                ];
            }

            $pGuest = $master->guest;
            $pName = ($pGuest?->title?->name ? $pGuest->title->name . ' ' : '') . ($pGuest?->guest_name ?? 'Guest');
            $pPhone = $pGuest?->mobile ?: ($pGuest?->mobile_no ?: '-');

            $occupantNames = $allResBookings->map(function($rb) {
                $g = $rb->guest;
                return ($g?->title?->name ? $g->title->name . ' ' : '') . ($g?->guest_name ?? 'Guest');
            })->filter()->unique()->values()->all();

            $totalOccupants = count($occupantNames);

            $roomPart = $master->room?->room_number ? preg_replace('/^r[-_\s]?/i', '', trim($master->room->room_number)) : '100';
            $settleNo = $master->settle_number ?: ($master->folio_number ?: ('SET-' . $roomPart . '-' . $master->id));
            $bookingNo = $master->reserve_id ?: ('RES-' . $master->id);
            $checkinFmt = $master->reserve_date ? Carbon::parse($master->reserve_date)->format('d M Y') : '-';
            $checkoutFmt = $master->checkout_date ? Carbon::parse($master->checkout_date)->format('d M Y') : '-';

            // Room Charges
            $roomCharges = (float)($master->payable_amount > 0 ? $master->payable_amount : $master->total_amount);

            // Extra Services / Dining orders
            $extraOrders = \App\Models\RoomServiceOrder::with('items')
                ->whereIn('booking_id', $allResBookingIds)
                ->where('order_status', '!=', 'Cancelled')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            // Total extra services & food charged to folio (including already Settled in Folio)
            $extraServicesCharge = (float)$extraOrders->whereIn('payment_status', ['Charged to Room Folio', 'Settled in Folio'])->sum('total_amount');
            $faSummary = FoodAdvanceService::calculateSummary($master, $allResBookingIds, $extraOrders);
            $effectiveExtra = $faSummary['has_food_advance'] ? $faSummary['excess_total'] : $extraServicesCharge;
            $unusedAdvanceCredit = $faSummary['has_food_advance'] ? $faSummary['unused_advance'] : 0.00;

            $extraPaidCharges = (float)$extraOrders->whereNotIn('payment_status', ['Charged to Room Folio', 'Settled in Folio'])->sum('total_amount');
            $extraOrdersCount = $extraOrders->count();
            $extraOrdersDetailed = [];
            $extraItemsList = [];
            $foodOrdersCount = 0;
            $extraServicesOnlyCount = 0;
            $foodCharges = 0.0;
            $extraServicesOnlyCharges = 0.0;

            foreach ($extraOrders as $eo) {
                $isExtra = $eo->items->contains(fn($it) => !empty($it->hotel_service_id)) 
                    || ($eo->served_by !== 'POS Cashier' && empty($eo->table_number));
                
                if ($isExtra) {
                    $extraServicesOnlyCount++;
                    if (in_array($eo->payment_status, ['Charged to Room Folio', 'Settled in Folio'])) {
                        $extraServicesOnlyCharges += (float)$eo->total_amount;
                    }
                } else {
                    $foodOrdersCount++;
                    if (in_array($eo->payment_status, ['Charged to Room Folio', 'Settled in Folio'])) {
                        $foodCharges += (float)$eo->total_amount;
                    }
                }

                $orderItems = [];
                foreach ($eo->items as $it) {
                    $orderItems[] = "{$it->quantity}x {$it->item_name}";
                    $extraItemsList[] = "{$it->quantity}x {$it->item_name}";
                }
                $isPaid = !in_array($eo->payment_status, ['Charged to Room Folio']);
                $extraOrdersDetailed[] = [
                    'id' => $eo->id,
                    'order_number' => $eo->order_number,
                    'is_extra_service' => $isExtra,
                    'order_type' => $isExtra ? 'extra' : 'food',
                    'subtotal' => round((float)$eo->subtotal, 0),
                    'discount_type' => $eo->discount_type ?? null,
                    'discount_percentage' => (float)($eo->discount_percentage ?? 0),
                    'discount_amount' => round((float)($eo->discount_amount ?? 0), 0),
                    'tax_amount' => round((float)$eo->tax_amount, 0),
                    'cgst_amount' => round((float)$eo->tax_amount / 2, 2),
                    'sgst_amount' => round((float)$eo->tax_amount / 2, 2),
                    'total_amount' => round((float)$eo->total_amount, 0),
                    'date_time' => $eo->created_at ? $eo->created_at->format('d M Y, h:i A') : 'N/A',
                    'date_short' => $eo->created_at ? $eo->created_at->format('d M') : 'N/A',
                    'items_summary' => implode(', ', $orderItems),
                    'table_number' => $eo->table_number ?: null,
                    'payment_status' => $eo->payment_status,
                    'is_paid' => $isPaid,
                ];
            }

            $baseFoodForDiscount = $faSummary['has_food_advance'] ? $faSummary['excess_total'] : $foodCharges;
            $corpFoodDiscount = FoodAdvanceService::calculateCorporateFoodDiscount($master, $baseFoodForDiscount, $extraOrders);
            $effectiveFoodCharges = $corpFoodDiscount['net_food_charges'];
            $effectiveExtra = round($extraServicesOnlyCharges + $effectiveFoodCharges, 0);

            $attachFlag = (bool)($master->food_bill_attach_flag ?? false);
            $attachSvcCharge = $attachFlag ? round((float)($master->food_bill_atatch_service_charge ?? 0), 0) : 0.0;
            $afterAttachAmt = $attachFlag ? round((float)($master->after_attach_amount ?? 0), 0) : 0.0;
            $uniDiscAmt = round((float)($master->universal_discount_amount ?? 0), 0);

            $grandTotal = max(0, round($roomCharges + $effectiveExtra - $unusedAdvanceCredit - $uniDiscAmt, 0));

            $paymentsSum = (float)\App\Models\Payment::whereIn('booking_id', $allResBookingIds)->sum('amount');
            $advAmount = (float)$master->advance_amount;
            $settleAmount = (float)($master->settlements?->sum('paid_amount') ?? 0);
            $paid = max($paymentsSum, round($advAmount + $settleAmount, 2));

            $rem = max(0, round($grandTotal - $paid, 2));
            if (strtolower((string)$master->status) === 'settlement done' && $rem <= 1.0) {
                $rem = 0.0;
            }
            $isSettled = ($rem <= 0.01);

            if ($rem > 0.01) {
                $unsettledBookingsCount++;
            } else {
                $settledBookingsCount++;
            }

            $totalRoomChargesAll += $roomCharges;
            $totalExtraChargesAll += $effectiveExtra;
            $totalGrandBillAll += $grandTotal;
            $totalPaidAll += $paid;
            $totalRemainingAll += $rem;

            $checkedOutCount = $allResBookings->where('status', 'Checked Out')->count();
            $stayStatus = ($checkedOutCount >= $allResBookings->count()) ? 'Checked Out' : ($master->status ?: 'Confirmed');

            $transfers = \App\Models\RoomTransfer::with(['fromRoom', 'toRoom'])
                ->where(function ($q) use ($master, $allResBookingIds) {
                    $q->where('primary_booking_id', $master->id)
                      ->orWhereIn('booking_id', $allResBookingIds);
                })
                ->get();

            $transfersList = [];
            foreach ($transfers as $t) {
                $fromR = $t->fromRoom?->room_number ?? 'Room';
                $toR = $t->toRoom?->room_number ?? 'Room';
                $transfersList[] = [
                    'from' => $fromR,
                    'to' => $toR,
                    'date' => $t->transfer_date ? $t->transfer_date->format('d M') : '',
                    'diff' => (float)$t->tariff_difference,
                ];
            }

            $dIn = Carbon::parse($master->reserve_date ?: ($master->checkin_date ?: now()));
            $dOut = Carbon::parse($master->checkout_date ?: $dIn->copy()->addDay());
            $nights = max(1, (int)$dIn->diffInDays($dOut));
            $roomRate = (float)($master->room_rate ?: ($master->room?->rate ?: ($roomCharges / $nights)));
            $planName = $master->plan_name ?: ($master->plan?->plan_name ?? 'Room Only (EP)');
            $planPrice = (float)($master->plan_price ?? ($master->plan?->price ?? 0));
            $gstAmount = (float)($master->gst_amount ?? 0);
            $cgstAmount = round($gstAmount / 2, 2);
            $sgstAmount = $cgstAmount;

            $custGstin = $master->company_gst ?: ($master->company?->gstin ?: ($master->guest?->company_gst ?: ($master->guest?->company?->gstin ?: null)));
            $compName = $master->company?->name ?? ($master->new_company_name ?? ($master->company_name ?? null));
            $regTypeName = strtolower((string)($master->registrationType?->name ?? ''));
            $isCompanyBooking = !empty($master->company_id) || !empty($master->new_company_name) || str_contains($regTypeName, 'company') || str_contains($regTypeName, 'corporate');

            $bookingLedgers[] = [
                'id' => $master->id,
                'booking_id' => $master->id,
                'booking_number' => $bookingNo,
                'settle_number' => $settleNo,
                'folio_number' => $settleNo,
                'primary_guest_name' => $pName,
                'guest_name' => $pName,
                'company_name' => $compName ?: '-',
                'is_company' => $isCompanyBooking,
                'customer_gstin' => $custGstin,
                'primary_mobile' => $pPhone,
                'mobile_no' => $pPhone,
                'occupants_names' => $occupantNames,
                'total_occupants' => $totalOccupants,
                'rooms' => array_values($roomsMap),
                'room_number' => implode(', ', array_column($roomsMap, 'room_number')),
                'category' => $master->room?->categoryRelation?->name ?? ($master->categoryRelation?->name ?? 'Standard'),
                'room_rate' => $roomRate,
                'nights' => $nights,
                'plan_name' => $planName,
                'plan_price' => $planPrice,
                'meal_plan_charges' => round($planPrice * $nights, 2),
                'cgst_amount' => $cgstAmount,
                'sgst_amount' => $sgstAmount,
                'gst_amount' => $gstAmount,
                'checkin_date' => $checkinFmt,
                'checkout_date' => $checkoutFmt,
                'transfers' => $transfersList,
                'stay_status' => $stayStatus,
                'status' => $stayStatus,
                'pax_count' => $totalOccupants,
                'room_charges' => $roomCharges,
                'extra_service_charges' => $effectiveExtra,
                'food_charges' => $effectiveFoodCharges,
                'raw_food_charges' => $foodCharges,
                'corporate_food_discount' => $corpFoodDiscount,
                'total_food_discount' => $corpFoodDiscount['discount_amount'],
                'food_orders_count' => $foodOrdersCount,
                'extra_services_only_charges' => $extraServicesOnlyCharges,
                'extra_services_only_count' => $extraServicesOnlyCount,
                'unused_food_advance_credit' => $unusedAdvanceCredit,
                'food_advance' => $faSummary,
                'extra_paid_charges' => $extraPaidCharges,
                'extra_orders_count' => $extraOrdersCount,
                'extra_orders_detailed' => $extraOrdersDetailed,
                'extra_items_list' => $extraItemsList,
                'grand_total_bill' => $grandTotal,
                'total_bill' => $grandTotal,
                'paid_amount' => $paid,
                'total_paid' => $paid,
                'remaining_amount' => $rem,
                'remaining_balance' => $rem,
                'is_settled' => $isSettled,
                'food_bill_attach_flag' => $attachFlag,
                'food_bill_atatch_service_charge' => $attachSvcCharge,
                'after_attach_amount' => $afterAttachAmt,
                'id_card_type' => $pGuest?->idCardType?->name ?? 'ID Proof',
                'id_card_number' => $pGuest?->id_card_number ?: 'N/A',
                'discount_percentage' => (float)($master->discount_percentage ?? 0),
                'discount_amount' => (float)($master->discount_amount ?? 0),
                'advance_amount' => $advAmount,
            ];
        }

        // Append POS Walk-in / Takeaway orders with '-' for hotel room/folio fields
        $posTakeaways = \App\Models\PosOrder::with(['items', 'tableManage'])
            ->when(!$isAll, function ($q) use ($fromDate, $toDate) {
                $q->whereDate('created_at', '>=', $fromDate)
                  ->whereDate('created_at', '<=', $toDate);
            })
            ->where('is_kot', false)
            ->where(function($q) {
                $q->where('order_type', 'Takeaway')
                  ->orWhereNull('booking_id');
            })
            ->where('status', '!=', 'Cancelled')
            ->whereNotIn('billing_type', ['Charged to Room Folio', 'Pending Settlement'])
            ->where('payment_status', 'Paid')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($posTakeaways as $pwi) {
            $tableLabel = !empty($pwi->table_number) ? $pwi->table_number : null;
            $custName = $pwi->customer_name ?: ($tableLabel ? "{$tableLabel} Guest" : 'Takeaway Customer');
            $custPhone = $pwi->customer_phone ?: '-';
            $modeDesc = in_array(strtolower((string)$pwi->billing_type), ['cash paid', 'cash'], true)
                ? 'Cash Paid'
                : ($pwi->billing_type === 'Digital UPI / Card Paid' ? 'UPI / Card Paid' : ($pwi->billing_type ?: 'Paid'));

            $takeawayItems = [];
            foreach ($pwi->items as $it) {
                $takeawayItems[] = "{$it->quantity}x {$it->item_name}";
            }

            $amount = (float)$pwi->total_amount;
            $settledBookingsCount++;
            $totalGrandBillAll += $amount;
            $totalPaidAll += $amount;

            $stayStatus = $pwi->order_type === 'Table Dine-in'
                ? ('Table Dine-in (' . ($tableLabel ?: 'Table') . ')')
                : ($tableLabel ? ('Takeaway (' . $tableLabel . ')') : 'Takeaway POS');

            $assignedRoomOrTable = $pwi->room_number ? 'Room ' . $pwi->room_number : ($tableLabel ?: '-');

            $bookingLedgers[] = [
                'id' => 'pos_' . $pwi->id,
                'booking_id' => null,
                'booking_number' => 'N/A',
                'settle_number' => $pwi->order_number,
                'folio_number' => $pwi->order_number,
                'primary_guest_name' => $custName,
                'guest_name' => $custName,
                'customer_gstin' => $pwi->customer_gstin ?? null,
                'primary_mobile' => ($custPhone && $custPhone !== '-') ? $custPhone : 'N/A',
                'mobile_no' => ($custPhone && $custPhone !== '-') ? $custPhone : 'N/A',
                'occupants_names' => [$custName],
                'total_occupants' => 1,
                'rooms' => [],
                'room_number' => 'N/A',
                'category' => 'N/A',
                'checkin_date' => 'N/A',
                'checkout_date' => 'N/A',
                'transfers' => [],
                'stay_status' => $stayStatus,
                'status' => $stayStatus,
                'room_charges' => 0.00,
                'extra_service_charges' => 0.00,
                'extra_paid_charges' => $amount,
                'extra_orders_count' => 1,
                'extra_orders_detailed' => [
                    [
                        'id' => $pwi->id,
                        'order_number' => $pwi->order_number,
                        'total_amount' => $amount,
                        'date_time' => $pwi->created_at ? $pwi->created_at->format('d M Y, h:i A') : 'N/A',
                        'date_short' => $pwi->created_at ? $pwi->created_at->format('d M') : 'N/A',
                        'items_summary' => implode(', ', $takeawayItems),
                        'table_number' => $tableLabel,
                        'payment_status' => $modeDesc,
                        'is_paid' => true,
                    ]
                ],
                'extra_items_list' => $takeawayItems,
                'grand_total_bill' => $amount,
                'total_bill' => $amount,
                'paid_amount' => $amount,
                'total_paid' => $amount,
                'remaining_amount' => 0.00,
                'remaining_balance' => 0.00,
                'is_settled' => true,
            ];
        }

        // 5b. Banquet Hall Bookings
        $banquetBookings = \App\Models\BanquateHallBooking::with(['hall', 'menuItems', 'payments'])
            ->when(!$isAll, function ($q) use ($fromDate, $toDate) {
                $q->where(function ($sub) use ($fromDate, $toDate) {
                    $sub->whereDate('booking_date', '>=', $fromDate)->whereDate('booking_date', '<=', $toDate)
                        ->orWhere(function ($sub2) use ($fromDate, $toDate) {
                            $sub2->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate);
                        })
                        ->orWhere(function ($sub3) use ($fromDate, $toDate) {
                            $sub3->whereDate('checked_out_at', '>=', $fromDate)->whereDate('checked_out_at', '<=', $toDate);
                        });
                });
            })
            ->orderBy('id', 'desc')
            ->get();

        foreach ($banquetBookings as $bq) {
            $hallTot = round((float)$bq->hall_total, 2);
            $menuTot = round((float)$bq->menuItems->sum('total_amount'), 2);
            $discAmt = round((float)($bq->discount_amount ?? 0), 2);
            $grandTot = max(0, round($hallTot + $menuTot - $discAmt, 2));
            $paidAmt = round((float)$bq->paid_amount, 2);
            $remAmt = max(0, round($grandTot - $paidAmt, 2));
            $isSettled = ($bq->status === 'Checked Out') || ($remAmt <= 0.01);

            if ($isSettled) {
                $settledBookingsCount++;
            } else {
                $unsettledBookingsCount++;
            }

            $totalRoomChargesAll += $hallTot;
            $totalExtraChargesAll += $menuTot;
            $totalGrandBillAll += $grandTot;
            $totalPaidAll += $paidAmt;
            $totalRemainingAll += $remAmt;

            $menuSummaries = $bq->menuItems->map(fn($m) => "{$m->quantity}x {$m->item_name}")->all();
            $bookingLedgers[] = [
                'id' => 'bnq_' . $bq->id,
                'booking_id' => null,
                'banquet_booking_id' => $bq->id,
                'booking_number' => $bq->booking_number,
                'settle_number' => $bq->invoice_number ?: $bq->booking_number,
                'folio_number' => $bq->booking_number,
                'primary_guest_name' => $bq->guest_name,
                'guest_name' => $bq->guest_name,
                'customer_gstin' => $bq->gst_number,
                'primary_mobile' => $bq->guest_phone ?: 'N/A',
                'mobile_no' => $bq->guest_phone ?: 'N/A',
                'occupants_names' => [$bq->guest_name],
                'total_occupants' => (int)($bq->guest_capacity ?: 1),
                'rooms' => [],
                'room_number' => $bq->hall?->name ?: 'Banquet Hall',
                'category' => 'Banquet Hall',
                'checkin_date' => $bq->booking_date ? $bq->booking_date->format('d M Y') : '-',
                'checkout_date' => $bq->checked_out_at ? $bq->checked_out_at->format('d M Y') : '-',
                'transfers' => [],
                'stay_status' => 'Banquet (' . $bq->status . ')',
                'status' => 'Banquet (' . $bq->status . ')',
                'room_charges' => $hallTot,
                'extra_service_charges' => $menuTot,
                'extra_paid_charges' => $bq->status === 'Checked Out' ? $menuTot : 0.00,
                'extra_orders_count' => $bq->menuItems->count(),
                'extra_orders_detailed' => [],
                'extra_items_list' => $menuSummaries,
                'grand_total_bill' => $grandTot,
                'total_bill' => $grandTot,
                'paid_amount' => $paidAmt,
                'total_paid' => $paidAmt,
                'remaining_amount' => $remAmt,
                'remaining_balance' => $remAmt,
                'is_settled' => $isSettled,
            ];
        }

        return [
            'bookingLedgers' => $bookingLedgers,
            'totalRoomCharges' => $totalRoomChargesAll,
            'totalExtraCharges' => $totalExtraChargesAll,
            'totalGrandBill' => $totalGrandBillAll,
            'totalPaid' => $totalPaidAll,
            'totalRemaining' => $totalRemainingAll,
            'unsettledCount' => $unsettledBookingsCount,
            'settledCount' => $settledBookingsCount,
        ];
    }

    /**
     * Dedicated Night Audit Booking Dossier / Detail View Page
     */
    public function bookingView(Request $request, $id)
    {
        $detailsRes = app(FolioController::class)->getDetails($id);
        if ($detailsRes->getStatusCode() !== 200) {
            abort(404, 'Booking not found');
        }
        $folio = $detailsRes->getData(true)['folio'];
        $auditDate = $request->query('date', Carbon::today()->format('Y-m-d'));
        $backSource = $request->query('from', 'frontoffice');

        return view('frontoffice.nightaudit.view', compact('folio', 'auditDate', 'backSource'));
    }
}
