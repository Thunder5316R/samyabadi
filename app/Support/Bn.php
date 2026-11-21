<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Bangla number/date formatting. Server-side twin of the date line in app.js. */
class Bn
{
    private const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    public const BANGLA_MONTHS = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];
    public const EN_MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
    public const DAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    public static function digits(int|string|null $v): string
    {
        return strtr((string) $v, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }

    public static function ago(?CarbonInterface $t): string
    {
        if (! $t) {
            return '';
        }
        $m = (int) max(0, $t->diffInMinutes(now()));
        if ($m < 1) {
            return 'এইমাত্র';
        }
        if ($m < 60) {
            return self::digits($m).' মিনিট আগে';
        }
        if ($m < 60 * 24) {
            return self::digits(intdiv($m, 60)).' ঘণ্টা আগে';
        }

        return self::date($t);
    }

    /** e.g. "বিকেল ৪:৩৬" in Asia/Dhaka. */
    public static function clock(?CarbonInterface $t): string
    {
        if (! $t) {
            return '';
        }
        $t = $t->copy()->setTimezone('Asia/Dhaka');
        $h = (int) $t->format('G');
        $part = match (true) {
            $h >= 20 || $h < 4 => 'রাত',
            $h >= 18 => 'সন্ধ্যা',
            $h >= 15 => 'বিকেল',
            $h >= 12 => 'দুপুর',
            default => 'সকাল',
        };

        return $part.' '.self::digits(($h % 12 ?: 12).':'.$t->format('i'));
    }

    public static function date(CarbonInterface $t): string
    {
        $t = $t->copy()->setTimezone('Asia/Dhaka');

        return self::digits($t->day).' '.self::EN_MONTHS[$t->month - 1].' '.self::digits($t->year);
    }

    /** Bangladesh revised calendar (since 2019): Boishakh 1 = 14 April; first six months 31 days; Falgun 30 in leap years. */
    public static function banglaDate(CarbonInterface $t): array
    {
        $t = $t->copy()->setTimezone('Asia/Dhaka')->startOfDay();
        $y = $t->year;
        $start = $t->copy()->setDate($y, 4, 14);
        if ($t->lt($start)) {
            $y--;
            $start = $t->copy()->setDate($y, 4, 14);
        }
        $leap = ($y + 1) % 4 === 0 && (($y + 1) % 100 !== 0 || ($y + 1) % 400 === 0);
        $len = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, $leap ? 30 : 29, 30];
        $diff = (int) $start->diffInDays($t);
        $m = 0;
        while ($m < 11 && $diff >= $len[$m]) {
            $diff -= $len[$m];
            $m++;
        }

        return ['day' => $diff + 1, 'month' => $m, 'year' => $y - 593];
    }

    public static function dateLine(CarbonInterface $t): string
    {
        $b = self::banglaDate($t);
        $l = $t->copy()->setTimezone('Asia/Dhaka');

        return self::DAYS[$l->dayOfWeek].', '.self::digits($b['day']).' '.self::BANGLA_MONTHS[$b['month']].' '.self::digits($b['year']).' · '.self::date($l);
    }
}
