<?php

namespace App\Services;

use App\Models\StaffActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StaffLogService
{
    /**
     * Record a staff operation without storing any user_id — only the logged-in staff's name.
     */
    public static function record(string $module, string $action, array $meta = []): void
    {
        try {
            $user = Auth::user();
            $staffName = trim((string)($meta['staff_name'] ?? $user?->name ?? 'System'));
            if ($staffName === '') {
                $staffName = 'System';
            }

            $details = $meta['details'] ?? null;
            if (is_array($details)) {
                $details = json_encode($details, JSON_UNESCAPED_UNICODE);
            }

            StaffActivityLog::create([
                'staff_name'   => $staffName,
                'module'       => $module,
                'action'       => $action,
                'reference_no' => isset($meta['reference_no']) ? (string)$meta['reference_no'] : null,
                'room_number'  => isset($meta['room_number']) ? (string)$meta['room_number'] : null,
                'guest_name'   => isset($meta['guest_name']) ? (string)$meta['guest_name'] : null,
                'amount'       => isset($meta['amount']) && $meta['amount'] !== '' ? (float)$meta['amount'] : null,
                'details'      => $details,
                'logged_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('StaffLogService failed: ' . $e->getMessage());
        }
    }
}
