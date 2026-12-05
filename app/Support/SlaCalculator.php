<?php

namespace App\Support;

use Carbon\Carbon;

class SlaCalculator
{
    /**
     * Response SLA windows by priority (hours from creation).
     */
    public const HOURS = [
        'low' => 72,
        'medium' => 48,
        'high' => 24,
        'urgent' => 8,
    ];

    public static function dueDateFor(string $priority, ?Carbon $from = null): Carbon
    {
        $from = $from ?? Carbon::now();
        $hours = self::HOURS[$priority] ?? self::HOURS['medium'];

        return $from->copy()->addHours($hours);
    }

    public static function isBreached(?Carbon $dueDate, string $status = 'open'): bool
    {
        if ($status === 'resolved' || $dueDate === null) {
            return false;
        }

        return Carbon::now()->greaterThan($dueDate);
    }
}
