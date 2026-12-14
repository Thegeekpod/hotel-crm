<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'module',
        'action',
        'model_type',
        'model_id',
        'reference',
        'description',
        'old_values',
        'new_values',
        'user_id',
        'user_name',
        'ip_address',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public static function record(
        string $module,
        string $action,
        string $description,
        ?string $reference = null,
        $model = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $user = Auth::user();
            static::create([
                'module' => $module,
                'action' => $action,
                'model_type' => is_object($model) ? get_class($model) : (is_string($model) ? $model : null),
                'model_id' => is_object($model) && isset($model->id) ? (int)$model->id : null,
                'reference' => $reference,
                'description' => $description,
                'old_values' => $oldValues ?: null,
                'new_values' => $newValues ?: null,
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System',
                'ip_address' => request()?->ip(),
            ]);

            if (class_exists(\App\Services\StaffLogService::class)) {
                $modKey = strtolower($module) === 'store' ? 'store' : (strtolower($module) === 'pos' ? 'pos' : strtolower($module));
                $diffParts = [];
                if (!empty($oldValues)) {
                    $diffParts[] = 'Old: ' . json_encode($oldValues, JSON_UNESCAPED_UNICODE);
                }
                if (!empty($newValues)) {
                    $diffParts[] = 'Updated: ' . json_encode($newValues, JSON_UNESCAPED_UNICODE);
                }
                $fullDetails = $description . (!empty($diffParts) ? ' | ' . implode(' | ', $diffParts) : '');
                $amtVal = $newValues['total_amount'] ?? ($newValues['purchase_price'] ?? ($newValues['transferred_amount'] ?? ($newValues['price'] ?? null)));
                \App\Services\StaffLogService::record($modKey, $action, [
                    'reference_no' => $reference,
                    'room_number'  => $newValues['room_number'] ?? ($newValues['room'] ?? ($newValues['table'] ?? null)),
                    'guest_name'   => $newValues['customer_name'] ?? ($newValues['vendor_name'] ?? null),
                    'amount'       => is_numeric($amtVal) ? (float)$amtVal : null,
                    'details'      => $fullDetails,
                ]);
            }
        } catch (\Throwable $e) {
            // Do not break primary operations if activity logging fails
        }
    }
}
