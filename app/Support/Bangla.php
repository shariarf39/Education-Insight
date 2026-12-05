<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Bangla language helpers: digits, dates, Bangla calendar (বঙ্গাব্দ),
 * Hijri calendar, relative time and transliteration.
 */
class Bangla
{
    public const DIGITS_EN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public const DIGITS_BN = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    public const MONTHS_SHORT = ['জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];

    public const DAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    public const BANGLA_MONTHS = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];

    public const HIJRI_MONTHS = ['মহররম', 'সফর', 'রবিউল আউয়াল', 'রবিউস সানি', 'জমাদিউল আউয়াল', 'জমাদিউস সানি', 'রজব', 'শাবান', 'রমজান', 'শাওয়াল', 'জিলকদ', 'জিলহজ'];

    public const HIJRI_MONTHS_EN = ['Muharram', 'Safar', "Rabi' al-awwal", "Rabi' al-thani", 'Jumada al-awwal', 'Jumada al-thani', 'Rajab', "Sha'ban", 'Ramadan', 'Shawwal', "Dhu al-Qi'dah", 'Dhu al-Hijjah'];

    public const BANGLA_MONTHS_EN = ['Boishakh', 'Joishtho', 'Asharh', 'Srabon', 'Bhadro', 'Ashwin', 'Kartik', 'Agrahayon', 'Poush', 'Magh', 'Falgun', 'Choitro'];

    public static function digits(string|int|float|null $value): string
    {
        return str_replace(self::DIGITS_EN, self::DIGITS_BN, (string) $value);
    }

    public static function toEnglishDigits(string|int|null $value): string
    {
        return str_replace(self::DIGITS_BN, self::DIGITS_EN, (string) $value);
    }

    /** Localised number: Bangla digits when the active locale is bn. */
    public static function number(string|int|float|null $value, ?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'bn' ? self::digits($value) : (string) $value;
    }

    /** "শুক্রবার, ৪ ডিসেম্বর ২০২৬" */
    public static function date(CarbonInterface|string|null $date, bool $withDay = true, bool $withTime = false): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $out = self::digits($date->day).' '.self::MONTHS[$date->month - 1].' '.self::digits($date->year);
        if ($withDay) {
            $out = self::DAYS[$date->dayOfWeek].', '.$out;
        }
        if ($withTime) {
            $out .= ', '.self::time($date);
        }

        return $out;
    }

    public static function time(CarbonInterface $date): string
    {
        $h = $date->hour;
        $period = match (true) {
            $h < 4 => 'রাত',
            $h < 6 => 'ভোর',
            $h < 12 => 'সকাল',
            $h < 15 => 'দুপুর',
            $h < 18 => 'বিকেল',
            $h < 20 => 'সন্ধ্যা',
            default => 'রাত',
        };

        return $period.' '.self::digits($date->format('g:i'));
    }

    /** Compact date + time for admin tables: "৪ ডিসে ২০২৬, রাত ১০:৪৫" / "04 Dec 2026, 10:45 PM". */
    public static function short(CarbonInterface|string|null $date, ?string $locale = null): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        if (($locale ?? app()->getLocale()) !== 'bn') {
            return $date->format('d M Y, h:i A');
        }
        $month = self::MONTHS_SHORT[$date->month - 1];

        return self::digits($date->day).' '.$month.' '.self::digits($date->year).', '.self::time($date);
    }

    /** Compact date for admin tables: "৪ ডিসে ২০২৬" / "04 Dec 2026". */
    public static function shortDate(CarbonInterface|string|null $date, ?string $locale = null): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return ($locale ?? app()->getLocale()) === 'bn'
            ? self::digits($date->day).' '.self::MONTHS_SHORT[$date->month - 1].' '.self::digits($date->year)
            : $date->format('d M Y');
    }

    /** Localised date for either language. */
    public static function localDate(CarbonInterface|string|null $date, ?string $locale = null, bool $withTime = false): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        if (($locale ?? app()->getLocale()) === 'bn') {
            return self::date($date, true, $withTime);
        }

        return $date->format($withTime ? 'l, j F Y, g:i A' : 'l, j F Y');
    }

    /**
     * Bangla calendar (Bangladesh revised 2019): year starts 14 April.
     * First six months have 31 days, Falgun 29 (30 in leap years), others 30.
     *
     * @return array{day:int, month:int, year:int}
     */
    public static function banglaCalendar(?CarbonInterface $date = null): array
    {
        $date = ($date ?? now())->copy()->startOfDay();
        $startYear = ($date->month > 4 || ($date->month === 4 && $date->day >= 14)) ? $date->year : $date->year - 1;
        $start = Carbon::create($startYear, 4, 14)->startOfDay();
        $days = (int) $start->diffInDays($date);
        $leap = Carbon::create($startYear + 1, 1, 1)->isLeapYear();
        $lengths = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, $leap ? 30 : 29, 30];

        $month = 0;
        while ($month < 11 && $days >= $lengths[$month]) {
            $days -= $lengths[$month];
            $month++;
        }

        return ['day' => $days + 1, 'month' => $month + 1, 'year' => $startYear - 593];
    }

    public static function banglaCalendarDate(?CarbonInterface $date = null, ?string $locale = null): string
    {
        $b = self::banglaCalendar($date);
        if (($locale ?? app()->getLocale()) === 'bn') {
            return self::digits($b['day']).' '.self::BANGLA_MONTHS[$b['month'] - 1].' '.self::digits($b['year']).' বঙ্গাব্দ';
        }

        return $b['day'].' '.self::BANGLA_MONTHS_EN[$b['month'] - 1].' '.$b['year'].' BS';
    }

    /** @return array{day:int, month:int, year:int} */
    public static function hijri(?CarbonInterface $date = null, int $adjust = 0): array
    {
        $date = ($date ?? now())->copy()->addDays($adjust);
        if (class_exists(\IntlCalendar::class)) {
            $cal = \IntlCalendar::createInstance('Asia/Dhaka', 'en_US@calendar=islamic-umalqura');
            $cal->setTime($date->getTimestamp() * 1000);

            return [
                'day' => $cal->get(\IntlCalendar::FIELD_DAY_OF_MONTH),
                'month' => $cal->get(\IntlCalendar::FIELD_MONTH) + 1,
                'year' => $cal->get(\IntlCalendar::FIELD_YEAR),
            ];
        }

        // Arithmetic (tabular) fallback.
        $jd = gregoriantojd($date->month, $date->day, $date->year);
        $l = $jd - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = intdiv(10985 - $l, 5316) * intdiv(50 * $l, 17719) + intdiv($l, 5670) * intdiv(43 * $l, 15238);
        $l = $l - intdiv(30 - $j, 15) * intdiv(17719 * $j, 50) - intdiv($j, 16) * intdiv(15238 * $j, 43) + 29;
        $m = intdiv(24 * $l, 709);

        return ['day' => $l - intdiv(709 * $m, 24), 'month' => $m, 'year' => 30 * $n + $j - 30];
    }

    public static function hijriDate(?CarbonInterface $date = null, ?string $locale = null, int $adjust = 0): string
    {
        $h = self::hijri($date, $adjust);
        if (($locale ?? app()->getLocale()) === 'bn') {
            return self::digits($h['day']).' '.self::HIJRI_MONTHS[$h['month'] - 1].' '.self::digits($h['year']).' হিজরি';
        }

        return $h['day'].' '.self::HIJRI_MONTHS_EN[$h['month'] - 1].' '.$h['year'].' AH';
    }

    /** "৫ মিনিট আগে" */
    public static function ago(CarbonInterface|string|null $date, ?string $locale = null): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $locale ??= app()->getLocale();
        $diff = max(0, now()->getTimestamp() - $date->getTimestamp());

        if ($locale !== 'bn') {
            return $date->diffForHumans();
        }

        return match (true) {
            $diff < 60 => 'এইমাত্র',
            $diff < 3600 => self::digits(intdiv($diff, 60)).' মিনিট আগে',
            $diff < 86400 => self::digits(intdiv($diff, 3600)).' ঘণ্টা আগে',
            $diff < 86400 * 7 => self::digits(intdiv($diff, 86400)).' দিন আগে',
            default => self::date($date, false),
        };
    }

    public static function readingTime(?string $html): int
    {
        $words = count(preg_split('/\s+/u', trim(strip_tags((string) $html)), -1, PREG_SPLIT_NO_EMPTY));

        return max(1, (int) ceil($words / 200));
    }

    /** Transliterate Bangla text to a Latin slug. */
    public static function transliterate(string $text): string
    {
        static $map = [
            'ক্ষ' => 'kkh', 'জ্ঞ' => 'gg', 'শ্র' => 'shr',
            'অ' => 'o', 'আ' => 'a', 'ই' => 'i', 'ঈ' => 'i', 'উ' => 'u', 'ঊ' => 'u', 'ঋ' => 'ri', 'এ' => 'e', 'ঐ' => 'oi', 'ও' => 'o', 'ঔ' => 'ou',
            'ক' => 'k', 'খ' => 'kh', 'গ' => 'g', 'ঘ' => 'gh', 'ঙ' => 'ng', 'চ' => 'ch', 'ছ' => 'chh', 'জ' => 'j', 'ঝ' => 'jh', 'ঞ' => 'n',
            'ট' => 't', 'ঠ' => 'th', 'ড' => 'd', 'ঢ' => 'dh', 'ণ' => 'n', 'ত' => 't', 'থ' => 'th', 'দ' => 'd', 'ধ' => 'dh', 'ন' => 'n',
            'প' => 'p', 'ফ' => 'f', 'ব' => 'b', 'ভ' => 'bh', 'ম' => 'm', 'য' => 'j', 'র' => 'r', 'ল' => 'l', 'শ' => 'sh', 'ষ' => 'sh',
            'স' => 's', 'হ' => 'h', 'ড়' => 'r', 'ঢ়' => 'rh', 'য়' => 'y', 'ৎ' => 't', 'ং' => 'ng', 'ঃ' => 'h', 'ঁ' => '',
            'া' => 'a', 'ি' => 'i', 'ী' => 'i', 'ু' => 'u', 'ূ' => 'u', 'ৃ' => 'ri', 'ে' => 'e', 'ৈ' => 'oi', 'ো' => 'o', 'ৌ' => 'ou', '্' => '',
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ];

        return Str::slug(strtr($text, $map));
    }

    /**
     * Slug for a title. Keeps Bangla characters by default (allowed in URLs),
     * or transliterates to English when $transliterate is true.
     */
    public static function slug(string $title, bool $transliterate = false): string
    {
        if ($transliterate) {
            return Str::limit(self::transliterate($title), 120, '') ?: Str::random(8);
        }
        $slug = preg_replace('/[^\p{Bengali}\p{L}\p{N}\s-]+/u', '', mb_strtolower($title));
        $slug = preg_replace('/[\s_-]+/u', '-', trim($slug));

        return mb_substr(trim($slug, '-'), 0, 120) ?: Str::random(8);
    }
}
