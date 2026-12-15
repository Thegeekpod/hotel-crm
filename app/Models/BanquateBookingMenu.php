<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BanquateBookingMenu extends Model
{
    use HasFactory;

    protected $table = 'banquate_booking_menus';

    protected $fillable = [
        'banquate_hall_booking_id',
        'pos_item_id',
        'item_name',
        'quantity',
        'unit_price',
        'gst_mode',
        'gst_percentage',
        'subtotal',
        'gst_amount',
        'total_amount',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'gst_percentage' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function hallBooking()
    {
        return $this->belongsTo(BanquateHallBooking::class, 'banquate_hall_booking_id');
    }
}
