<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BanquateBookingPayment extends Model
{
    use HasFactory;

    protected $table = 'banquate_booking_payments';

    protected $fillable = [
        'banquate_hall_booking_id',
        'receipt_number',
        'payment_type',
        'amount',
        'payment_mode',
        'reference_no',
        'remarks',
        'received_by',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function hallBooking()
    {
        return $this->belongsTo(BanquateHallBooking::class, 'banquate_hall_booking_id');
    }

    public function booking()
    {
        return $this->belongsTo(BanquateHallBooking::class, 'banquate_hall_booking_id');
    }
}
