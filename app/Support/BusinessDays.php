<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Adds business days (Monday to Friday). There is no public-holiday calendar, so a holiday counts as a working day.
 */
class BusinessDays
{
    public static function add(Carbon $from, int $days): Carbon
    {
        $date = $from->copy();

        while ($days > 0) {
            $date->addDay();

            if (! $date->isWeekend()) {
                $days--;
            }
        }

        return $date;
    }
}
