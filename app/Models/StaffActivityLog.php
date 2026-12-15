<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffActivityLog extends Model
{
    protected $table = 'staff_activity_logs';

    protected $fillable = [
        'staff_name',
        'module',
        'action',
        'reference_no',
        'room_number',
        'guest_name',
        'amount',
        'details',
        'logged_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'logged_at' => 'datetime',
    ];

    public const MODULES = [
        'arrivals'       => 'Arrivals',
        'room_assign'    => 'Room Assign',
        'checkin'        => 'Check-In',
        'add_guest'      => 'Add Guest',
        'extra_services' => 'Extra Services',
        'extended_date'  => 'Extended Date',
        'pos'            => 'POS',
        'store'          => 'Store',
        'banquet'        => 'Banquet',
        'settlement'     => 'Settlement',
        'guest_edit'     => 'Guest Edit',
        'checkout'       => 'Checkout',
    ];
}
