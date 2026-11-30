<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Gregorian → Jalali (Solar Hijri) conversion for public date display.
 *
 * Pure PHP, no extension required. The algorithm is the well known 33-year
 * cycle conversion used by jalaali-js / jdf and is exact for the supported
 * range (1900–2100), which is all a portfolio site needs.
 */
final class Jalali
{
    public const MONTHS = [
        1  => 'فروردین',
        2  => 'اردیبهشت',
        3  => 'خرداد',
        4  => 'تیر',
        5  => 'مرداد',
        6  => 'شهریور',
        7  => 'مهر',
        8  => 'آبان',
        9  => 'آذر',
        10 => 'دی',
        11 => 'بهمن',
        12 => 'اسفند',
    ];

    /**
     * @return array{0: int, 1: int, 2: int} [year, month, day]
     */
    public static function fromGregorian(int $year, int $month, int $day): array
    {
        $gDaysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

        $gy = $month > 2 ? $year + 1 : $year;

        $days = 355666
            + (365 * $year)
            + intdiv($gy + 3, 4)
            - intdiv($gy + 99, 100)
            + intdiv($gy + 399, 400)
            + $day
            + $gDaysInMonth[$month - 1];

        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;

        $jy   += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy   += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /**
     * Format a MySQL datetime / date string as a readable Jalali date.
     *
     * @param string $pattern j = day, F = month name, Y = year, H:i = time
     */
    public static function format(?string $value, string $pattern = 'j F Y'): string
    {
        if ($value === null || trim($value) === '') {
            return '';
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return '';
        }

        [$jy, $jm, $jd] = self::fromGregorian(
            (int) date('Y', $timestamp),
            (int) date('n', $timestamp),
            (int) date('j', $timestamp)
        );

        $replacements = [
            'j' => (string) $jd,
            'F' => self::MONTHS[$jm] ?? '',
            'Y' => (string) $jy,
        ];

        $output = '';

        for ($index = 0, $length = strlen($pattern); $index < $length; $index++) {
            $char = $pattern[$index];

            if ($char === 'H' || $char === 'i') {
                $output .= date(($char === 'H' ? 'H' : 'i'), $timestamp);
                continue;
            }

            $output .= $replacements[$char] ?? $char;
        }

        return $output;
    }

    public static function year(?string $value = null): int
    {
        $timestamp = $value === null ? time() : strtotime($value);

        if ($timestamp === false) {
            $timestamp = time();
        }

        return self::fromGregorian(
            (int) date('Y', $timestamp),
            (int) date('n', $timestamp),
            (int) date('j', $timestamp)
        )[0];
    }
}