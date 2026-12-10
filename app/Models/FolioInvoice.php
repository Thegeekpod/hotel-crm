<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FolioInvoice extends Model
{
    protected $table = 'folio_invoices';

    protected $fillable = [
        'booking_id',
        'bill_mode',
        'sequence_number',
        'invoice_number',
        'billing_option',
        'category_label',
        'amount',
        'generated_by',
        'generated_at',
    ];

    protected $casts = [
        'sequence_number' => 'integer',
        'amount' => 'decimal:2',
        'generated_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function generatedByUser()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public const SPLIT_MODES = ['combined', 'room', 'food', 'extra'];

    public const BILLING_OPTIONS = [
        'split' => [
            'label' => 'Split Bill',
            'description' => 'Separate Invoice for Room Tariff, Food, and Extra Services',
            'invoices' => [
                'room' => 'Room Tariff',
                'food' => 'Food',
                'extra' => 'Extra Services',
            ],
        ],
        'combined' => [
            'label' => 'Combined Bill',
            'description' => 'Room + Food + Extra Services in one single Invoice',
            'invoices' => [
                'combined' => 'Room + Food + Extra Services',
            ],
        ],
        'food_merge' => [
            'label' => 'Food Merge with Room',
            'description' => 'Food added to Room Invoice; Extra Services gets separate Invoice',
            'invoices' => [
                'room' => 'Room + Food',
                'extra' => 'Extra Services',
            ],
        ],
        'extra_merge' => [
            'label' => 'Extra Services Merge with Room',
            'description' => 'Extra Services added to Room Invoice; Food gets separate Invoice',
            'invoices' => [
                'room' => 'Room + Extra Services',
                'food' => 'Food',
            ],
        ],
        'all_merge' => [
            'label' => 'All Charges Merge with Room',
            'description' => 'Room + Food + Extra Services all merged inside Room Invoice',
            'invoices' => [
                'room' => 'All Charges (Merged in Room)',
            ],
        ],
    ];

    /**
     * Backward-compatible legacy fallback formatter when old rows lack saved invoice_number.
     */
    public static function formatNumber(int|string $id, ?string $year = null): string
    {
        return self::formatFromConfig((int) $id, null, $year ? \Carbon\Carbon::create((int) $year, 1, 1) : null);
    }

    /**
     * Load Admin Invoice Number Configuration from AppSetting.
     */
    public static function getConfig(): array
    {
        return [
            'prefix' => (string) AppSetting::get('invoice_prefix', 'INV'),
            'suffix' => (string) AppSetting::get('invoice_suffix', ''),
            'include_year' => filter_var(AppSetting::get('invoice_include_year', '1'), FILTER_VALIDATE_BOOLEAN),
            'year_format' => (string) AppSetting::get('invoice_year_format', 'YYYY'),
            'include_month' => filter_var(AppSetting::get('invoice_include_month', '0'), FILTER_VALIDATE_BOOLEAN),
            'month_format' => (string) AppSetting::get('invoice_month_format', 'MM'),
            'separator' => (string) AppSetting::get('invoice_separator', '-'),
            'sequence_position' => (string) AppSetting::get('invoice_sequence_position', 'end'),
            'starting_number' => max(1, (int) AppSetting::get('invoice_starting_number', 1)),
            'padding' => max(1, min(8, (int) AppSetting::get('invoice_number_padding', 3))),
        ];
    }

    /**
     * Save Admin Invoice Number Configuration into AppSetting.
     */
    public static function saveConfig(array $data): array
    {
        $map = [
            'invoice_prefix' => trim((string) ($data['prefix'] ?? '')),
            'invoice_suffix' => trim((string) ($data['suffix'] ?? '')),
            'invoice_include_year' => !empty($data['include_year']) ? '1' : '0',
            'invoice_year_format' => in_array($data['year_format'] ?? 'YYYY', ['YYYY', 'YY'], true) ? $data['year_format'] : 'YYYY',
            'invoice_include_month' => !empty($data['include_month']) ? '1' : '0',
            'invoice_month_format' => in_array($data['month_format'] ?? 'MM', ['MM', 'MMM'], true) ? $data['month_format'] : 'MM',
            'invoice_separator' => (string) ($data['separator'] ?? '-'),
            'invoice_sequence_position' => in_array($data['sequence_position'] ?? 'end', ['start', 'middle', 'end', 'before_suffix', 'after_suffix'], true)
                ? $data['sequence_position']
                : 'end',
            'invoice_starting_number' => (string) max(1, (int) ($data['starting_number'] ?? 1)),
            'invoice_number_padding' => (string) max(1, min(8, (int) ($data['padding'] ?? 3))),
        ];

        foreach ($map as $key => $val) {
            AppSetting::set($key, $val);
        }

        return self::getConfig();
    }

    /**
     * Format a sequence integer according to configurable Admin settings.
     */
    public static function formatFromConfig(int $seq, ?array $config = null, ?\Carbon\Carbon $date = null): string
    {
        $cfg = $config ? array_merge(self::getConfig(), $config) : self::getConfig();
        $dt = $date ?: now();

        $prefix = trim((string) ($cfg['prefix'] ?? ''));
        $suffix = trim((string) ($cfg['suffix'] ?? ''));
        $sep = (string) ($cfg['separator'] ?? '-');
        $pad = max(1, min(8, (int) ($cfg['padding'] ?? 3)));
        $seqStr = str_pad((string) max(1, $seq), $pad, '0', STR_PAD_LEFT);

        $yearPart = '';
        if (!empty($cfg['include_year'])) {
            $yearPart = ($cfg['year_format'] ?? 'YYYY') === 'YY' ? $dt->format('y') : $dt->format('Y');
        }

        $monthPart = '';
        if (!empty($cfg['include_month'])) {
            $monthPart = ($cfg['month_format'] ?? 'MM') === 'MMM' ? strtoupper($dt->format('M')) : $dt->format('m');
        }

        $dateParts = array_values(array_filter([$yearPart, $monthPart], fn ($v) => $v !== ''));
        $pos = (string) ($cfg['sequence_position'] ?? 'end');

        $tokens = [];
        switch ($pos) {
            case 'start':
                if ($seqStr !== '') $tokens[] = $seqStr;
                if ($prefix !== '') $tokens[] = $prefix;
                foreach ($dateParts as $dp) $tokens[] = $dp;
                if ($suffix !== '') $tokens[] = $suffix;
                break;

            case 'middle':
                if ($prefix !== '') $tokens[] = $prefix;
                if ($seqStr !== '') $tokens[] = $seqStr;
                foreach ($dateParts as $dp) $tokens[] = $dp;
                if ($suffix !== '') $tokens[] = $suffix;
                break;

            case 'after_suffix':
                if ($prefix !== '') $tokens[] = $prefix;
                foreach ($dateParts as $dp) $tokens[] = $dp;
                if ($suffix !== '') $tokens[] = $suffix;
                if ($seqStr !== '') $tokens[] = $seqStr;
                break;

            case 'end':
            case 'before_suffix':
            default:
                if ($prefix !== '') $tokens[] = $prefix;
                foreach ($dateParts as $dp) $tokens[] = $dp;
                if ($seqStr !== '') $tokens[] = $seqStr;
                if ($suffix !== '') $tokens[] = $suffix;
                break;
        }

        return implode($sep, $tokens);
    }

    /**
     * Allocate the next unique sequence number + formatted invoice string (inside DB transaction).
     */
    public static function allocateNextInvoiceNumber(?array $config = null): array
    {
        $cfg = $config ?: self::getConfig();
        $maxExistingSeq = (int) (self::whereNotNull('sequence_number')->lockForUpdate()->max('sequence_number') ?? 0);
        $nextSeq = max((int) ($cfg['starting_number'] ?? 1), $maxExistingSeq + 1);

        $formatted = self::formatFromConfig($nextSeq, $cfg);
        while (self::where('invoice_number', $formatted)->exists()) {
            $nextSeq++;
            $formatted = self::formatFromConfig($nextSeq, $cfg);
        }

        return [
            'sequence_number' => $nextSeq,
            'invoice_number' => $formatted,
        ];
    }

    /**
     * Generate pre-settlement (or fallback) invoices for a booking under one of the 5 billing options.
     */
    public static function generateForBooking(
        Booking $booking,
        string $billingOption = 'combined',
        array $amountsByMode = [],
        ?int $userId = null,
        bool $replaceIfUnsettled = false
    ): array {
        if (!Schema::hasTable('folio_invoices')) {
            return [];
        }

        if (!isset(self::BILLING_OPTIONS[$billingOption])) {
            $billingOption = 'combined';
        }

        $isSettledOrOut = in_array(strtolower(trim((string) ($booking->status ?? ''))), ['settlement done', 'settled', 'checked out'], true);

        return DB::transaction(function () use ($booking, $billingOption, $amountsByMode, $userId, $replaceIfUnsettled, $isSettledOrOut) {
            $existing = self::where('booking_id', $booking->id)
                ->orderBy('sequence_number', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            if ($existing->isNotEmpty()) {
                return $existing->map(fn ($row) => self::serializeInvoiceRow($row))->all();
            }

            $cfg = self::getConfig();
            $spec = self::BILLING_OPTIONS[$billingOption]['invoices'];
            $now = now();
            $created = [];

            foreach ($spec as $mode => $catLabel) {
                $alloc = self::allocateNextInvoiceNumber($cfg);
                $row = self::create([
                    'booking_id' => $booking->id,
                    'bill_mode' => $mode,
                    'sequence_number' => $alloc['sequence_number'],
                    'invoice_number' => $alloc['invoice_number'],
                    'billing_option' => $billingOption,
                    'category_label' => $catLabel,
                    'amount' => round((float) ($amountsByMode[$mode] ?? 0), 2),
                    'generated_by' => $userId,
                    'generated_at' => $now,
                ]);
                $created[] = self::serializeInvoiceRow($row);
            }

            if (Schema::hasColumn('bookings', 'bill_generation_mode')) {
                $booking->bill_generation_mode = $billingOption;
                $booking->bill_generated_at = $now;
                $booking->save();
            }

            return $created;
        });
    }

    public static function serializeInvoiceRow(self $row): array
    {
        $invNo = $row->invoice_number ?: self::formatNumber($row->id, $row->created_at?->format('Y'));
        return [
            'id' => $row->id,
            'bill_mode' => $row->bill_mode,
            'sequence_number' => $row->sequence_number,
            'invoice_number' => $invNo,
            'billing_option' => $row->billing_option ?: 'combined',
            'category_label' => $row->category_label ?: match ($row->bill_mode) {
                'room' => 'Room Tariff',
                'food' => 'Food',
                'extra' => 'Extra Services',
                default => 'Room + Food + Extra Services',
            },
            'amount' => (float) ($row->amount ?? 0),
            'generated_at' => ($row->generated_at ?: $row->created_at)?->format('d M Y, h:i A'),
        ];
    }

    /**
     * Fetch issued invoices for a booking keyed by bill_mode.
     * IMPORTANT: If invoices already exist (generated pre-settlement), NEVER create new invoice numbers during settlement.
     */
    public static function getMapForBooking(Booking $booking, bool $issueFallbackIfNoneOnSettled = false): array
    {
        if (!Schema::hasTable('folio_invoices')) {
            return [];
        }

        $rows = self::where('booking_id', $booking->id)
            ->orderBy('sequence_number', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($rows->isEmpty() && $issueFallbackIfNoneOnSettled) {
            $mode = $booking->bill_generation_mode && isset(self::BILLING_OPTIONS[$booking->bill_generation_mode])
                ? $booking->bill_generation_mode
                : 'combined';
            self::generateForBooking($booking, $mode);
            $rows = self::where('booking_id', $booking->id)
                ->orderBy('sequence_number', 'asc')
                ->orderBy('id', 'asc')
                ->get();
        }

        return $rows->mapWithKeys(function ($row) {
            $invNo = $row->invoice_number ?: self::formatNumber($row->id, $row->created_at?->format('Y'));
            return [$row->bill_mode => $invNo];
        })->all();
    }

    /**
     * Fetch ordered list of issued invoice objects for display.
     */
    public static function getListForBooking(Booking $booking): array
    {
        if (!Schema::hasTable('folio_invoices')) {
            return [];
        }

        return self::where('booking_id', $booking->id)
            ->orderBy('sequence_number', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn ($row) => self::serializeInvoiceRow($row))
            ->values()
            ->all();
    }
}
