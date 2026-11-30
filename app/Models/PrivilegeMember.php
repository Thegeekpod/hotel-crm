<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrivilegeMember extends Model
{
    use HasFactory;

    protected $table = 'privilege_members';

    protected $fillable = [
        'guest_id',
        'guest_name',
        'guest_phone',
        'privilege_number',
        'room_discount_type',
        'room_discount_value',
        'food_discount_type',
        'food_discount_value',
        'status',
    ];

    protected $casts = [
        'room_discount_value' => 'float',
        'food_discount_value' => 'float',
    ];

    public function guest()
    {
        return $this->belongsTo(Guest::class, 'guest_id');
    }

    public function getFormattedRoomDiscountAttribute(): string
    {
        $val = (float)($this->room_discount_value ?? 0);
        if ($val <= 0) {
            return 'No Discount';
        }
        if ($this->room_discount_type === 'amount') {
            return '₹ ' . number_format($val, 2);
        }
        return $val . '%';
    }

    public function getFormattedFoodDiscountAttribute(): string
    {
        $val = (float)($this->food_discount_value ?? 0);
        if ($val <= 0) {
            return 'No Discount';
        }
        if ($this->food_discount_type === 'amount') {
            return '₹ ' . number_format($val, 2);
        }
        return $val . '%';
    }
}
