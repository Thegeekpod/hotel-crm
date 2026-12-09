<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingTariffSegment extends Model
{
    protected $table = 'booking_tariff_segments';

    protected $fillable = [
        'booking_id',
        'start_date',
        'end_date',
        'nights',
        'room_rate',
        'plan_price',
        'segment_total',
        'note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'nights' => 'integer',
        'room_rate' => 'decimal:2',
        'plan_price' => 'decimal:2',
        'segment_total' => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /**
     * Seed the initial tariff segment from the booking if none exists yet.
     */
    public static function seedInitialIfEmpty(Booking $primaryBooking, ?float $overrideRate = null): void
    {
        if (static::where('booking_id', $primaryBooking->id)->exists()) {
            return;
        }

        $dIn = Carbon::parse($primaryBooking->checkin_date ?: $primaryBooking->reserve_date ?: now())->startOfDay();
        $nights = max(1, (int) ($primaryBooking->total_nights ?? 1));
        $dOut = $primaryBooking->checkout_date
            ? Carbon::parse($primaryBooking->checkout_date)->startOfDay()
            : $dIn->copy()->addDays($nights);

        if ($dOut->lte($dIn)) {
            $dOut = $dIn->copy()->addDays($nights);
        }

        $nights = max(1, (int) $dIn->diffInDays($dOut));
        $rate = round(max(0, (float) ($overrideRate ?? $primaryBooking->room_rate ?? 0)), 2);
        $planPrice = round(max(0, (float) ($primaryBooking->plan_price ?? 0)), 2);

        static::create([
            'booking_id' => $primaryBooking->id,
            'start_date' => $dIn->toDateString(),
            'end_date' => $dOut->toDateString(),
            'nights' => $nights,
            'room_rate' => $rate,
            'plan_price' => $planPrice,
            'segment_total' => round(($rate + $planPrice) * $nights, 2),
            'note' => 'Initial Check-In',
        ]);
    }

    /**
     * Preserve earlier day tariff(s) and apply the new tariff from the next day (extending 1-night stays by +1 night).
     */
    public static function applyRateFromNextDay(
        Booking $primaryBooking,
        float $newRate,
        float $previousRate,
        ?CarbonInterface $today = null,
        ?string $note = null
    ): array {
        $newRate = round(max(0, $newRate), 2);
        $previousRate = round(max(0, $previousRate), 2);
        $planPrice = round(max(0, (float) ($primaryBooking->plan_price ?? 0)), 2);

        static::seedInitialIfEmpty($primaryBooking, $previousRate);

        $dIn = Carbon::parse($primaryBooking->checkin_date ?: $primaryBooking->reserve_date ?: now())->startOfDay();
        $origNights = max(1, (int) ($primaryBooking->total_nights ?? 1));
        $dOut = $primaryBooking->checkout_date
            ? Carbon::parse($primaryBooking->checkout_date)->startOfDay()
            : $dIn->copy()->addDays($origNights);

        if ($dOut->lte($dIn)) {
            $dOut = $dIn->copy()->addDays($origNights);
        }

        $refToday = ($today ? $today->copy() : now())->startOfDay();

        if ($origNights <= 1 || $refToday->gte($dOut)) {
            $splitDate = $dOut->copy();
            $newCheckout = $dOut->copy()->addDay();
        } else {
            $splitDate = $refToday->gt($dIn) ? $refToday : $dIn->copy()->addDay();
            $newCheckout = $dOut->copy();
        }

        // Remove any segments starting on or after the split date
        static::where('booking_id', $primaryBooking->id)
            ->whereDate('start_date', '>=', $splitDate->toDateString())
            ->delete();

        // Trim any segment spanning across the split date so prior days keep their original rate
        $overlapping = static::where('booking_id', $primaryBooking->id)
            ->whereDate('start_date', '<', $splitDate->toDateString())
            ->whereDate('end_date', '>', $splitDate->toDateString())
            ->get();

        foreach ($overlapping as $seg) {
            $segStart = Carbon::parse($seg->start_date)->startOfDay();
            $keptNights = max(1, (int) $segStart->diffInDays($splitDate));
            $seg->end_date = $splitDate->toDateString();
            $seg->nights = $keptNights;
            $seg->segment_total = round(((float) $seg->room_rate + (float) $seg->plan_price) * $keptNights, 2);
            $seg->save();
        }

        $newSegNights = max(1, (int) $splitDate->diffInDays($newCheckout));
        static::create([
            'booking_id' => $primaryBooking->id,
            'start_date' => $splitDate->toDateString(),
            'end_date' => $newCheckout->toDateString(),
            'nights' => $newSegNights,
            'room_rate' => $newRate,
            'plan_price' => $planPrice,
            'segment_total' => round(($newRate + $planPrice) * $newSegNights, 2),
            'note' => $note ?: 'Updated Tariff (Added Guest)',
        ]);

        $newTotalNights = max(1, (int) $dIn->diffInDays($newCheckout));
        $primaryBooking->checkout_date = $newCheckout->toDateString();
        $primaryBooking->total_nights = $newTotalNights;
        $primaryBooking->room_rate = $newRate;
        if ($primaryBooking->status === 'Checked In' && $newTotalNights > 1) {
            $primaryBooking->save();
        }

        // Sync checkout date & total nights to active additional guest bookings
        Booking::where('primary_booking_id', $primaryBooking->id)
            ->whereNotIn('status', ['Checked Out', 'Cancelled'])
            ->update([
                'checkout_date' => $newCheckout->toDateString(),
                'total_nights' => $newTotalNights,
            ]);

        return static::recalculatePrimaryBookingFromSegments($primaryBooking);
    }

    /**
     * Recalculate primary booking total_amount, discount, GST, payable, and balance from its segments.
     */
    public static function recalculatePrimaryBookingFromSegments(Booking $primaryBooking): array
    {
        $segments = static::where('booking_id', $primaryBooking->id)
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        $totalAmount = round((float) $segments->sum('segment_total'), 2);
        $latestSegment = $segments->last();
        $effectiveRate = $latestSegment ? round((float) $latestSegment->room_rate, 2) : (float) $primaryBooking->room_rate;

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
        $settlePaid = (float) Settlement::where('booking_id', $primaryBooking->id)->sum('paid_amount');
        if ($settlePaid <= 0) {
            $settlePaid = (float) Payment::where('booking_id', $primaryBooking->id)
                ->where('payment_type', 'Settlement')
                ->sum('amount');
        }
        $balance = max(0, round($payable - $advPaid - $settlePaid, 2));

        $primaryBooking->room_rate = $effectiveRate;
        $primaryBooking->total_amount = $totalAmount;
        $primaryBooking->discount_amount = $discAmt;
        $primaryBooking->gst_amount = $gstAmt;
        $primaryBooking->payable_amount = $payable;
        $primaryBooking->balance = $balance;
        $primaryBooking->save();

        return [
            'room_rate' => $effectiveRate,
            'total_nights' => (int) $primaryBooking->total_nights,
            'checkout_date' => $primaryBooking->checkout_date ? Carbon::parse($primaryBooking->checkout_date)->toDateString() : null,
            'total_amount' => $totalAmount,
            'payable_amount' => $payable,
            'balance' => $balance,
        ];
    }
}
