<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArraivalService extends Model
{
    use HasFactory;

    protected $table = 'arraival_services';

    protected $fillable = [
        'booking_id',
        'hotel_service_id',
        'service_name',
        'price',
        'quantity',
        'total_amount',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quantity' => 'integer',
        'total_amount' => 'decimal:2',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function hotelService()
    {
        return $this->belongsTo(HotelService::class, 'hotel_service_id');
    }
}
