<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BanquateHallBooking extends Model
{
    use HasFactory;

    protected $table = 'banquate_hall_bookings';

    protected $fillable = [
        'booking_number',
        'invoice_number',
        'banquet_hall_id',
        'guest_name',
        'guest_phone',
        'guest_email',
        'guest_address',
        'company_name',
        'gst_number',
        'guest_capacity',
        'hall_price',
        'gst_mode',
        'gst_percentage',
        'hall_subtotal',
        'hall_gst_amount',
        'hall_total',
        'discount_type',
        'discount_value',
        'discount_amount',
        'booking_date',
        'start_time',
        'duration_hours',
        'end_time',
        'event_type',
        'remarks',
        'advance_amount',
        'paid_amount',
        'payment_mode',
        'status',
        'checked_out_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'guest_capacity' => 'integer',
        'hall_price' => 'decimal:2',
        'gst_percentage' => 'decimal:2',
        'hall_subtotal' => 'decimal:2',
        'hall_gst_amount' => 'decimal:2',
        'hall_total' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'duration_hours' => 'decimal:2',
        'advance_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'checked_out_at' => 'datetime',
    ];

    public function hall()
    {
        return $this->belongsTo(BanquetHall::class, 'banquet_hall_id');
    }

    public function menuItems()
    {
        return $this->hasMany(BanquateBookingMenu::class, 'banquate_hall_booking_id');
    }

    public function payments()
    {
        return $this->hasMany(BanquateBookingPayment::class, 'banquate_hall_booking_id')->orderBy('id', 'asc');
    }
}
