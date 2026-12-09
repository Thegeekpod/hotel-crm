<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use HasFactory;

    protected $table = 'rooms';

    protected $fillable = [
        'room_number',
        'floor_id',
        'category_id',
        'bedding_config_id',
        'plan_id',
        'rate',
        'status',
        'amenities',
        'notes',
    ];

    protected $casts = [
        'amenities' => 'array',
        'rate' => 'decimal:2',
    ];

    protected $appends = [
        'floor',
        'category',
        'bedding_config',
        'plan',
        'amenities_names',
        'pax_capacity',
    ];

    /**
     * Dynamic Accessors for legacy compatibility & view bindings
     */
    public function getFloorAttribute(): ?string
    {
        return $this->floorRelation?->floor ? (string)$this->floorRelation->floor : null;
    }

    public function getCategoryAttribute(): ?string
    {
        return $this->categoryRelation?->name ?? null;
    }

    public function getBeddingConfigAttribute(): ?string
    {
        return $this->beddingConfigRelation?->name ?? null;
    }

    public function getPlanAttribute(): ?string
    {
        return $this->planRelation?->plan_name ?? null;
    }

    public function getPaxCapacityAttribute(): string
    {
        if ($this->beddingConfigRelation) {
            $adults = $this->beddingConfigRelation->max_adults ?? 2;
            $children = $this->beddingConfigRelation->max_children ?? 0;
            $total = $this->beddingConfigRelation->max_total ?? ($adults + $children);
            return "Max {$adults} Adults" . ($children > 0 ? ", {$children} Child" : "") . " ({$total} Pax)";
        }
        return 'Max 2 Adults (3 Pax)';
    }

    public function getAmenitiesDataAttribute(): \Illuminate\Database\Eloquent\Collection
    {
        $ids = is_array($this->amenities) ? $this->amenities : [];
        return Amenity::whereIn('id', $ids)->get();
    }

    public function getAmenitiesNamesAttribute(): array
    {
        $ids = is_array($this->amenities) ? $this->amenities : [];
        return Amenity::whereIn('id', $ids)->pluck('name')->toArray();
    }

    /**
     * Relationships matching foreign keys
     */
    public function floorRelation(): BelongsTo
    {
        return $this->belongsTo(Floor::class, 'floor_id');
    }

    public function categoryRelation(): BelongsTo
    {
        return $this->belongsTo(RoomCategory::class, 'category_id');
    }

    public function beddingConfigRelation(): BelongsTo
    {
        return $this->belongsTo(BeddingConfig::class, 'bedding_config_id');
    }

    public function planRelation(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(RoomMaintenance::class, 'room_id');
    }

    public function latestMaintenance(): HasOne
    {
        return $this->hasOne(RoomMaintenance::class, 'room_id')->latestOfMany();
    }

    public function housekeepingHistories(): HasMany
    {
        return $this->hasMany(RoomHousekeepingHistory::class, 'room_id');
    }

    public function latestHousekeepingHistory(): HasOne
    {
        return $this->hasOne(RoomHousekeepingHistory::class, 'room_id')->latestOfMany();
    }

    public function operationalHistories(): HasMany
    {
        return $this->hasMany(RoomOperationalHistory::class, 'room_id');
    }

    public function latestOperationalHistory(): HasOne
    {
        return $this->hasOne(RoomOperationalHistory::class, 'room_id')->latestOfMany();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'room_id');
    }

    public function activeBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'room_id')
            ->whereIn('status', ['Confirmed', 'Arrived', 'Checked In', 'Stay Over', 'Settlement Done']);
    }

    public function currentBooking(): HasOne
    {
        return $this->hasOne(Booking::class, 'room_id')
            ->whereIn('status', ['Confirmed', 'Arrived', 'Checked In', 'Stay Over', 'Settlement Done'])
            ->latestOfMany();
    }

    public function activeBooking(): HasOne
    {
        return $this->hasOne(Booking::class, 'room_id')
            ->whereIn('status', ['Confirmed', 'Arrived', 'Checked In', 'Stay Over', 'Settlement Done'])
            ->latestOfMany();
    }

    /**
     * Resolve the primary (first) active booking for this room, avoiding secondary occupant overrides.
     */
    public function primaryActiveBooking(): ?Booking
    {
        $statusPriority = static fn ($status) => match ($status) {
            'Checked In' => 1,
            'Stay Over' => 2,
            'Arrived' => 3,
            'Confirmed' => 4,
            'Settlement Done' => 5,
            default => 6,
        };

        $candidates = $this->relationLoaded('activeBookings')
            ? $this->activeBookings
            : $this->activeBookings()->with(['guest.title', 'primaryBooking.guest.title'])->get();

        $chosen = $candidates->sort(function ($a, $b) use ($statusPriority) {
            $sa = $statusPriority($a->status);
            $sb = $statusPriority($b->status);
            if ($sa !== $sb) {
                return $sa <=> $sb;
            }
            $pa = is_null($a->primary_booking_id) ? 0 : 1;
            $pb = is_null($b->primary_booking_id) ? 0 : 1;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            if (!empty($a->reserve_id) && $a->reserve_id === $b->reserve_id) {
                return $a->id <=> $b->id;
            }
            return $b->id <=> $a->id;
        })->first();

        if (!$chosen) {
            return null;
        }

        if ($chosen->primary_booking_id && $chosen->primaryBooking) {
            return $chosen->primaryBooking;
        }

        return $chosen;
    }


    public function guests(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Guest::class, Booking::class, 'room_id', 'id', 'id', 'guest_id');
    }

    public function activeGuests()
    {
        return $this->hasManyThrough(Guest::class, Booking::class, 'room_id', 'id', 'id', 'guest_id')
            ->whereIn('bookings.status', ['Confirmed', 'Arrived', 'Checked In', 'Stay Over', 'Settlement Done']);
    }

    public function getCurrentGuestAttribute()
    {
        return $this->currentBooking?->guest;
    }
}

