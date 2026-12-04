<?php

namespace Tests\Unit;

use App\Support\Bangla;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BanglaTest extends TestCase
{
    public function test_digit_conversion_both_ways(): void
    {
        $this->assertSame('১২৩৪৫৬৭৮৯০', Bangla::digits('1234567890'));
        $this->assertSame('2026', Bangla::toEnglishDigits('২০২৬'));
    }

    public function test_full_bangla_date_format(): void
    {
        $this->assertSame('শুক্রবার, ৪ ডিসেম্বর ২০২৬', Bangla::date(Carbon::create(2026, 12, 4)));
    }

    public function test_bangla_calendar_new_year_and_known_dates(): void
    {
        // Pohela Boishakh is 14 April.
        $this->assertSame(['day' => 1, 'month' => 1, 'year' => 1433], Bangla::banglaCalendar(Carbon::create(2026, 4, 14)));
        // Victory Day (16 Dec) is 1 Poush.
        $this->assertSame(['day' => 1, 'month' => 9, 'year' => 1433], Bangla::banglaCalendar(Carbon::create(2026, 12, 16)));
        // 21 February is 8 Falgun.
        $this->assertSame(['day' => 8, 'month' => 11, 'year' => 1432], Bangla::banglaCalendar(Carbon::create(2026, 2, 21)));
        $this->assertStringContainsString('বঙ্গাব্দ', Bangla::banglaCalendarDate(Carbon::create(2026, 12, 4), 'bn'));
    }

    public function test_hijri_date_is_produced(): void
    {
        $h = Bangla::hijri(Carbon::create(2026, 12, 4));
        $this->assertSame(1448, $h['year']);
        $this->assertStringContainsString('হিজরি', Bangla::hijriDate(Carbon::create(2026, 12, 4), 'bn'));
    }

    public function test_relative_time_in_bangla(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 4, 12));
        $this->assertSame('৫ মিনিট আগে', Bangla::ago(now()->subMinutes(5), 'bn'));
        $this->assertSame('২ ঘণ্টা আগে', Bangla::ago(now()->subHours(2), 'bn'));
        $this->assertSame('এইমাত্র', Bangla::ago(now(), 'bn'));
    }

    public function test_slugs_keep_bangla_or_transliterate(): void
    {
        $this->assertSame('ভর্তি-পরীক্ষা-শুরু', Bangla::slug('ভর্তি পরীক্ষা শুরু!'));
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', Bangla::slug('ভর্তি পরীক্ষা শুরু', true));
        $this->assertSame('dhaka', Bangla::transliterate('ঢাকা'));
    }
}
