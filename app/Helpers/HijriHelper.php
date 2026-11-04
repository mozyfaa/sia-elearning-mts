<?php

namespace App\Helpers;

use Carbon\Carbon;
use IntlDateFormatter;

class HijriHelper
{
    /**
     * Format Gregorian + Hijri date
     * Example: "Kamis, 15 Oktober 2026 · 3 Rabiul Akhir 1448 H"
     */
    public static function formatFull($date = null): string
    {
        $date = $date ? Carbon::parse($date) : Carbon::now();
        $gregorian = self::formatGregorian($date);
        $hijri = self::formatHijri($date);

        return "{$gregorian} · {$hijri}";
    }

    /**
     * Indonesian Gregorian format (e.g., "Kamis, 15 Oktober 2026")
     */
    public static function formatGregorian($date = null): string
    {
        $date = $date ? Carbon::parse($date)->locale('id') : Carbon::now()->locale('id');

        return $date->isoFormat('dddd, D MMMM Y');
    }

    /**
     * Hijri date format using PHP intl with robust fallback
     * Example: "3 Rabiul Akhir 1448 H"
     */
    public static function formatHijri($date = null): string
    {
        $date = $date ? Carbon::parse($date) : Carbon::now();

        if (class_exists('IntlDateFormatter')) {
            try {
                $formatter = new IntlDateFormatter(
                    'id_ID@calendar=islamic-civil',
                    IntlDateFormatter::FULL,
                    IntlDateFormatter::NONE,
                    'Asia/Jakarta',
                    IntlDateFormatter::TRADITIONAL,
                    'd MMMM y G'
                );

                $formatted = $formatter->format($date->timestamp);
                if ($formatted) {
                    // Normalize "AH" to "H"
                    return str_replace(['AH', 'Masehi'], ['H', 'H'], $formatted);
                }
            } catch (\Throwable $e) {
                // Fallback below
            }
        }

        // Algorithmic Ku-Masehi to Hijri fallback (Kuwaiti algorithm approximation)
        return self::approximateHijri($date);
    }

    private static function approximateHijri(Carbon $date): string
    {
        $m = $date->month;
        $d = $date->day;
        $y = $date->year;

        if ($y > 1582 || ($y == 1582 && $m > 10) || ($y == 1582 && $m == 10 && $d > 14)) {
            $jd = (int) ((1461 * ($y + 4800 + (int) (($m - 14) / 12))) / 4) +
                  (int) ((367 * ($m - 2 - 12 * (int) (($m - 14) / 12))) / 12) -
                  (int) ((3 * (int) ((($y + 4900 + (int) (($m - 14) / 12)) / 100))) / 4) +
                  $d - 32075;
        } else {
            $jd = 367 * $y - (int) ((7 * ($y + 5001 + (int) (($m - 9) / 7))) / 4) +
                  (int) ((275 * $m) / 9) + $d + 1729777;
        }

        $l = $jd - 1948440 + 10632;
        $n = (int) (($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = ((int) ((10985 - $l) / 5316)) * ((int) ((50 * $l) / 17719)) +
             ((int) ($l / 5670)) * ((int) ((43 * $l) / 15238));
        $l = $l - ((int) ((30 - $j) / 15)) * ((int) ((17719 * $j) / 50)) -
             ((int) ($j / 16)) * ((int) ((15238 * $j) / 43)) + 29;
        $mHijri = (int) ((24 * $l) / 709);
        $dHijri = $l - (int) ((709 * $mHijri) / 24);
        $yHijri = 30 * $n + $j - 30;

        $hijriMonths = [
            1 => 'Muharram',
            2 => 'Safar',
            3 => 'Rabiul Awwal',
            4 => 'Rabiul Akhir',
            5 => 'Jumadil Awwal',
            6 => 'Jumadil Akhir',
            7 => 'Rajab',
            8 => "Sya'ban",
            9 => 'Ramadhan',
            10 => 'Syawal',
            11 => 'Dzulqa\'dah',
            12 => 'Dzulhijjah',
        ];

        $monthName = $hijriMonths[$mHijri] ?? 'Bulan '.$mHijri;

        return "{$dHijri} {$monthName} {$yHijri} H";
    }
}
