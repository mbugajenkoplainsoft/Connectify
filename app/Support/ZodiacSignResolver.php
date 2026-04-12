<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class ZodiacSignResolver
{
    /**
     * Resolve tropical Sun sign from a birth date.
     */
    public static function fromBirthdate(string|CarbonInterface $birthdate): string
    {
        $date = $birthdate instanceof CarbonInterface ? $birthdate : Carbon::parse($birthdate);

        $month = (int) $date->month;
        $day = (int) $date->day;
        $monthDay = $month * 100 + $day;

        if (($monthDay >= 1222) || ($monthDay <= 119)) {
            return 'Capricorn';
        }

        return match (true) {
            $monthDay <= 218 => 'Aquarius',
            $monthDay <= 320 => 'Pisces',
            $monthDay <= 419 => 'Aries',
            $monthDay <= 520 => 'Taurus',
            $monthDay <= 620 => 'Gemini',
            $monthDay <= 722 => 'Cancer',
            $monthDay <= 822 => 'Leo',
            $monthDay <= 922 => 'Virgo',
            $monthDay <= 1022 => 'Libra',
            $monthDay <= 1121 => 'Scorpio',
            $monthDay <= 1221 => 'Sagittarius',
            default => throw new InvalidArgumentException('Invalid birthdate value supplied.'),
        };
    }
}

