<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    protected $fillable = [
        'reserve_id',
        'settle_number',
        'folio_number',
        'guest_id',
        'room_id',
        'category_id',
        'registration_type_id',
        'reservation_mode_id',
        'company_id',
        'has_gst',
        'company_name',
        'company_address',
        'company_gst',
        'new_company_name',
        'new_company_address',
        'new_company_gstin',
        'new_company_phone',
        'plan_id',
        'plan_name',
        'plan_original_price',
        'plan_price',
        'plan_discount_amount',
        'checkin_date',
        'checkin_time',
        'reserve_date',
        'reserve_time',
        'checkout_date',
        'checkout_time',
        'total_nights',
        'requested_guests',
        'requested_children',
        'requested_rooms',
        'room_rate',
        'total_amount',
        'discount_percentage',
        'discount_amount',
        'universal_discount_type',
        'universal_discount_value',
        'universal_discount_amount',
        'food_discount',
        'food_value',
        'gst_type',
        'gst_percentage_id',
        'gst_percentage',
        'gst_amount',
        'payable_amount',
        'advance_amount',
        'balance',
        'food_bill_attach_flag',
        'food_bill_atatch_service_charge',
        'after_attach_amount',
        'bill_generation_mode',
        'bill_generated_at',
        'merge_charge_amount',
        'merge_room_share',
        'merge_food_share',
        'merge_extra_share',
        'merge_remarks',
        'status',
        'primary_booking_id',
        'remarks',
    ];

    /**
     * Backward-compatible folio_number accessor and mutator mapped to settle_number
     */
    public function getFolioNumberAttribute()
    {
        return $this->attributes['settle_number'] ?? ($this->attributes['folio_number'] ?? null);
    }

    public function setFolioNumberAttribute($value)
    {
        $this->attributes['settle_number'] = $value;
    }

    protected $casts = [
        'checkin_date' => 'date',
        'reserve_date' => 'date',
        'checkout_date' => 'date',
        'total_nights' => 'integer',
        'requested_guests' => 'integer',
        'requested_children' => 'integer',
        'requested_rooms' => 'integer',
        'plan_original_price' => 'decimal:2',
        'plan_price' => 'decimal:2',
        'plan_discount_amount' => 'decimal:2',
        'room_rate' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'discount_percentage' => 'float',
        'discount_amount' => 'decimal:2',
        'universal_discount_value' => 'float',
        'universal_discount_amount' => 'decimal:2',
        'food_value' => 'decimal:2',
        'food_bill_attach_flag' => 'boolean',
        'food_bill_atatch_service_charge' => 'decimal:2',
        'after_attach_amount' => 'decimal:2',
        'bill_generated_at' => 'datetime',
        'merge_charge_amount' => 'decimal:2',
        'merge_room_share' => 'decimal:2',
        'merge_food_share' => 'decimal:2',
        'merge_extra_share' => 'decimal:2',
        'gst_percentage' => 'float',
        'gst_amount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'balance' => 'decimal:2',
    ];

    /**
     * Backward-compatible reserve_date accessors/mutators
     */
    public function getReserveDateAttribute($value)
    {
        return $value ? \Carbon\Carbon::parse($value) : ($this->attributes['checkin_date'] ? \Carbon\Carbon::parse($this->attributes['checkin_date']) : null);
    }

    public function getReserveTimeAttribute($value)
    {
        return $value ?: ($this->attributes['checkin_time'] ?? null);
    }

    public function getPlanNameAttribute($value)
    {
        return !empty($value) ? $value : ($this->plan?->plan_name ?? 'None');
    }

    public function getPlanPriceAttribute($value)
    {
        if ($value !== null) {
            return (float)$value;
        }
        return (float)($this->plan?->price ?? 0.00);
    }

    public function getPlanOriginalPriceAttribute($value)
    {
        if ($value !== null) {
            return (float)$value;
        }
        return (float)($this->plan?->price ?? 0.00);
    }

    public function getPlanDiscountAmountAttribute($value)
    {
        if ($value !== null) {
            return (float)$value;
        }
        return 0.00;
    }

    /**
     * Guest delegation accessors
     */
    public function getGuestNameAttribute()
    {
        return $this->guest?->guest_name;
    }

    public function getTitleAttribute()
    {
        return $this->guest?->title;
    }

    public function getNationalityAttribute()
    {
        return $this->guest?->nationality;
    }

    public function getIdCardTypeAttribute()
    {
        return $this->guest?->idCardType;
    }

    public function getIdCardNumberAttribute()
    {
        return $this->guest?->id_card_number;
    }

    public function getMobileAttribute()
    {
        return $this->guest?->mobile;
    }

    public function getEmailAttribute()
    {
        return $this->guest?->email;
    }

    public function getCityAttribute()
    {
        return $this->guest?->city;
    }

    public function getGuestAddressAttribute()
    {
        return $this->guest?->guest_address;
    }

    public function getHasPrivilegeCardAttribute()
    {
        return (bool)($this->guest?->has_privilege_card);
    }

    public function getPrivilegeCardNoAttribute()
    {
        return $this->guest?->privilege_card_no;
    }

    public function getPaymentModeAttribute()
    {
        return $this->payments()->latest()->first()?->paymentMode;
    }

    public function getPaymentRemarksAttribute()
    {
        return $this->payments()->latest()->first()?->payment_remarks ?? $this->remarks;
    }

    /**
     * Generate auto Reserve ID (e.g., 830\2026-2027)
     */
    public static function generateNextReserveId(): string
    {
        $currentMonth = (int)date('n');
        $currentYear = (int)date('Y');
        
        $finYear = ($currentMonth >= 4) 
            ? $currentYear . '-' . ($currentYear + 1) 
            : ($currentYear - 1) . '-' . $currentYear;

        $latest = self::where('reserve_id', 'like', "%\\{$finYear}")
            ->orWhere('reserve_id', 'like', "%/{$finYear}")
            ->orderBy('id', 'desc')
            ->first();

        $nextNum = 830;
        if ($latest && preg_match('/^(\d+)/', $latest->reserve_id, $matches)) {
            $nextNum = ((int)$matches[1]) + 1;
        } else {
            $count = self::count();
            $nextNum = max(830, 829 + $count + 1);
        }

        return "{$nextNum}\\{$finYear}";
    }

    /**
     * Generate Settle Number (e.g., SET-101-492)
     */
    public static function generateSettleNumber(?string $roomNumber = null): string
    {
        $room = $roomNumber ?: 'G';
        $rand = rand(100, 999);
        return "SET-{$room}-{$rand}";
    }

    /**
     * Backward-compatible alias for generateFolioNumber
     */
    public static function generateFolioNumber(?string $roomNumber = null): string
    {
        return self::generateSettleNumber($roomNumber);
    }

    /* -------------------------------------------------------------------------- */
    /*                                Relationships                               */
    /* -------------------------------------------------------------------------- */

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function categoryRelation(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'category_id');
    }

    public function registrationType(): BelongsTo
    {
        return $this->belongsTo(RegistrationType::class, 'registration_type_id');
    }

    public function reservationMode(): BelongsTo
    {
        return $this->belongsTo(ReservationMode::class, 'reservation_mode_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function foodAdvance(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FoodAdvance::class, 'booking_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function gstPercentage(): BelongsTo
    {
        return $this->belongsTo(GstPercentage::class, 'gst_percentage_id');
    }

    public function primaryBooking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'primary_booking_id');
    }

    public function additionalBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'primary_booking_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'booking_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class, 'booking_id');
    }

    public function checkouts(): HasMany
    {
        return $this->hasMany(Checkout::class, 'booking_id');
    }

    public function latestCheckout(): HasOne
    {
        return $this->hasOne(Checkout::class, 'booking_id')->latestOfMany();
    }

    public function roomServiceOrders(): HasMany
    {
        return $this->hasMany(RoomServiceOrder::class, 'booking_id')->latest();
    }

    public function arraivalServices(): HasMany
    {
        return $this->hasMany(ArraivalService::class, 'booking_id')->orderBy('id');
    }

    public function roomTransfers(): HasMany
    {
        return $this->hasMany(RoomTransfer::class, 'booking_id')->latest();
    }

    public function allReservationTransfers(): HasMany
    {
        return $this->hasMany(RoomTransfer::class, 'primary_booking_id')->latest();
    }

    public function tariffSegments(): HasMany
    {
        return $this->hasMany(BookingTariffSegment::class, 'booking_id')
            ->orderBy('start_date')
            ->orderBy('id');
    }

    /**
     * Compute room & guest quota progress for this reservation group.
     */
    public function getRoomQuotaSummary(): array
    {
        $master = $this->primary_booking_id
            ? (static::with(['additionalBookings'])->find($this->primary_booking_id) ?? $this)
            : $this;

        $group = collect([$master])->concat(
            $master->relationLoaded('additionalBookings')
                ? $master->additionalBookings
                : $master->additionalBookings()->get()
        )->unique('id');

        $activeGroup = $group->filter(fn($b) => !in_array((string)$b->status, ['Cancelled', 'No Show'], true));

        $assignedRoomIds = $activeGroup->pluck('room_id')->filter()->unique()->values();
        $checkedInStatuses = ['Checked In', 'Stay Over', 'Settlement Done', 'Checked Out'];
        $checkedInGroup = $activeGroup->filter(fn($b) => in_array((string)$b->status, $checkedInStatuses, true));
        $checkedInRoomIds = $checkedInGroup->pluck('room_id')->filter()->unique()->values();

        $reqRooms = max(
            1,
            (int)($master->requested_rooms ?: 0),
            $assignedRoomIds->count(),
            $checkedInRoomIds->count()
        );
        $reqGuests = max(
            1,
            (int)($master->requested_guests ?: 0),
            $activeGroup->count()
        );

        $checkedInRoomsCount = $checkedInRoomIds->count();
        $assignedRoomsCount = $assignedRoomIds->count();
        $remainingRooms = max(0, $reqRooms - $checkedInRoomsCount);
        $heldUnassignedSlots = in_array((string)$master->status, ['Cancelled', 'No Show', 'Checked Out'], true)
            ? 0
            : max(0, $reqRooms - $assignedRoomsCount);

        $checkedInGuestsCount = $checkedInGroup->count();
        $remainingGuests = max(0, $reqGuests - $checkedInGuestsCount);

        return [
            'requested_rooms' => $reqRooms,
            'requested_guests' => $reqGuests,
            'requested_children' => (int)($master->requested_children ?? 0),
            'assigned_rooms_count' => $assignedRoomsCount,
            'checked_in_rooms_count' => $checkedInRoomsCount,
            'remaining_rooms' => $remainingRooms,
            'held_unassigned_slots' => $heldUnassignedSlots,
            'checked_in_guests_count' => $checkedInGuestsCount,
            'remaining_guests' => $remainingGuests,
            'assigned_room_ids' => $assignedRoomIds->all(),
            'checked_in_room_ids' => $checkedInRoomIds->all(),
        ];
    }

    /**
     * Count unassigned arrival room slots currently held across active bookings for [startDate, endDate).
     */
    public static function getHeldUnassignedSlotsForDates(string $startDate, string $endDate, ?int $excludeMasterId = null): int
    {
        $masters = static::with('additionalBookings')
            ->whereNull('primary_booking_id')
            ->when($excludeMasterId, fn($q) => $q->where('id', '!=', $excludeMasterId))
            ->whereIn('status', ['Confirmed', 'Arrived', 'Stay Over', 'Checked In'])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereDate('reserve_date', '<', $endDate)
                  ->where(function ($sub) use ($startDate) {
                      $sub->whereDate('checkout_date', '>', $startDate)
                          ->orWhereNull('checkout_date');
                  });
            })
            ->where(function ($q) {
                $q->whereNull('room_id')
                  ->orWhere('requested_rooms', '>', 1);
            })
            ->get();

        $totalHeld = 0;
        foreach ($masters as $m) {
            $summary = $m->getRoomQuotaSummary();
            $totalHeld += $summary['held_unassigned_slots'];
        }
        return $totalHeld;
    }

    /**
     * Summarize active inventory and free-sale room count for [startDate, endDate).
     */
    public static function getInventoryForDates(string $startDate, string $endDate, ?int $excludeMasterId = null): array
    {
        $conflictingRoomIds = static::whereNotNull('room_id')
            ->when($excludeMasterId, function ($q) use ($excludeMasterId) {
                $q->where('id', '!=', $excludeMasterId)
                  ->where(function ($sub) use ($excludeMasterId) {
                      $sub->whereNull('primary_booking_id')
                          ->orWhere('primary_booking_id', '!=', $excludeMasterId);
                  });
            })
            ->whereIn('status', ['Confirmed', 'Checked In', 'Arrived', 'Stay Over'])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereDate('reserve_date', '<', $endDate)
                  ->where(function ($sub) use ($startDate) {
                      $sub->whereDate('checkout_date', '>', $startDate)
                          ->orWhereNull('checkout_date');
                  });
            })
            ->pluck('room_id')
            ->unique()
            ->values()
            ->all();

        $totalActiveRooms = Room::where('status', 'Active')->count();
        $physicallyVacantCount = Room::where('status', 'Active')
            ->whereNotIn('id', $conflictingRoomIds)
            ->count();

        $heldUnassignedSlots = static::getHeldUnassignedSlotsForDates($startDate, $endDate, $excludeMasterId);
        $availableForNewBooking = max(0, $physicallyVacantCount - $heldUnassignedSlots);

        return [
            'total_active_rooms' => $totalActiveRooms,
            'conflicting_room_ids' => $conflictingRoomIds,
            'physically_vacant_count' => $physicallyVacantCount,
            'held_unassigned_slots' => $heldUnassignedSlots,
            'available_for_new_booking' => $availableForNewBooking,
        ];
    }

    /**
     * Recalculate master booking totals across all distinct assigned rooms in this reservation group.
     */
    public static function recalculateMultiRoomTotals(self $masterBooking): void
    {
        $master = $masterBooking->primary_booking_id
            ? (static::find($masterBooking->primary_booking_id) ?? $masterBooking)
            : $masterBooking;

        $group = static::where(function ($q) use ($master) {
            $q->where('id', $master->id)
              ->orWhere('primary_booking_id', $master->id);
        })->whereNotIn('status', ['Cancelled', 'No Show'])->orderBy('id')->get();

        $nights = max(1, (int)($master->total_nights ?? 1));
        $roomRatesByRoom = [];
        foreach ($group as $b) {
            if (!$b->room_id) continue;
            $rId = (int)$b->room_id;
            $rate = (float)($b->room_rate ?? 0);
            $plan = (float)($b->plan_price ?? 0);
            if (!isset($roomRatesByRoom[$rId])) {
                $roomRatesByRoom[$rId] = ['rate' => $rate, 'plan' => $plan];
            } elseif ($roomRatesByRoom[$rId]['rate'] <= 0 && $rate > 0) {
                $roomRatesByRoom[$rId]['rate'] = $rate;
            }
        }

        if (empty($roomRatesByRoom)) {
            $totalAmount = round(((float)$master->room_rate + (float)$master->plan_price) * $nights, 2);
        } elseif ($master->tariffSegments()->exists() && count($roomRatesByRoom) === 1) {
            $totalAmount = round((float)$master->tariffSegments()->sum('segment_total'), 2);
        } else {
            $totalAmount = 0.0;
            foreach ($roomRatesByRoom as $rp) {
                $totalAmount += round(($rp['rate'] + $rp['plan']) * $nights, 2);
            }
        }

        $discPct = (float)($master->discount_percentage ?? 0);
        $discAmt = $discPct > 0
            ? round(($totalAmount * $discPct) / 100, 0)
            : min($totalAmount, round((float)($master->discount_amount ?? 0), 0));

        $netAfterDisc = max(0, round($totalAmount - $discAmt, 0));
        $gstPct = (float)($master->gst_percentage ?? 0);
        $gstType = $master->gst_type ?: 'exclusive';

        if ($gstPct > 0 && $netAfterDisc > 0) {
            if ($gstType === 'inclusive') {
                $payable = $netAfterDisc;
                $gstAmt = round($payable - ($payable / (1 + ($gstPct / 100))), 2);
            } else {
                $gstAmt = round(($netAfterDisc * $gstPct) / 100, 0);
                $payable = round($netAfterDisc + $gstAmt, 0);
            }
        } else {
            $gstAmt = 0.0;
            $payable = $netAfterDisc;
        }

        $advPaid = round((float)($master->advance_amount ?? 0), 0);
        $settlePaid = round((float)Settlement::where('booking_id', $master->id)->sum('paid_amount'), 0);
        if ($settlePaid <= 0) {
            $settlePaid = round((float)Payment::where('booking_id', $master->id)->where('payment_type', 'Settlement')->sum('amount'), 0);
        }
        $balance = max(0, round($payable - $advPaid - $settlePaid, 0));

        $master->total_amount = round($totalAmount, 2);
        $master->discount_amount = $discAmt;
        $master->gst_amount = $gstAmt;
        $master->payable_amount = $payable;
        $master->balance = $balance;
        $master->save();
    }
}

