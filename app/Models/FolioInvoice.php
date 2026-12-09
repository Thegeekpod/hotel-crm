<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class FolioInvoice extends Model
{
    protected $table = 'folio_invoices';

    protected $fillable = [
        'booking_id',
        'bill_mode',
    ];

    public const SPLIT_MODES = ['combined', 'room', 'food', 'extra'];

    /**
     * Get or sequentially issue unique per-split-bill invoice IDs after a folio is settled.
     */
    public static function getMapForBooking(Booking $booking, bool $issueIfSettled = false): array
    {
        if (!Schema::hasTable('folio_invoices')) {
            return [];
        }

        $existing = self::where('booking_id', $booking->id)
            ->orderBy('id', 'asc')
            ->get()
            ->pluck('id', 'bill_mode')
            ->map(fn ($id) => (string) $id)
            ->all();

        if (!$issueIfSettled) {
            return $existing;
        }

        foreach (self::SPLIT_MODES as $mode) {
            if (!isset($existing[$mode])) {
                $row = self::firstOrCreate([
                    'booking_id' => $booking->id,
                    'bill_mode' => $mode,
                ]);
                $existing[$mode] = (string) $row->id;
            }
        }

        return $existing;
    }
}
