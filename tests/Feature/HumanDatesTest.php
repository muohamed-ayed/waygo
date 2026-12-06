<?php

namespace Tests\Feature;

use App\Support\Dates;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Riders read dates like "الجمعة 4 ديسمبر · 5:48 م", not "2026-12-04 17:48". */
class HumanDatesTest extends TestCase
{
    public function test_arabic_date_time_names_the_day_and_month_and_uses_a_twelve_hour_clock(): void
    {
        $at = Carbon::parse('2026-12-04 17:48:00');

        $text = Dates::dateTime($at, 'ar');

        $this->assertStringContainsString('الجمعة', $text);
        $this->assertStringContainsString('ديسمبر', $text);
        $this->assertStringContainsString('5:48 م', $text);
        $this->assertStringNotContainsString('17:48', $text);
    }

    public function test_english_date_time_is_readable_and_short(): void
    {
        $text = Dates::dateTime(Carbon::parse('2026-12-04 17:48:00'), 'en');

        $this->assertStringContainsString('Fri 4', $text);
        $this->assertStringContainsString('Dec', $text);
        $this->assertStringContainsString('5:48 PM', $text);
    }

    public function test_midnight_and_noon_do_not_show_zero(): void
    {
        $this->assertStringContainsString('12:05 ص', Dates::time(Carbon::parse('2026-12-04 00:05:00'), 'ar'));
        $this->assertStringContainsString('12:00 م', Dates::time(Carbon::parse('2026-12-04 12:00:00'), 'ar'));
    }

    public function test_a_departure_tomorrow_never_reads_like_one_tonight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 22:30:00'));

        $this->assertSame('اليوم', Dates::dayLabel(Carbon::parse('2026-12-04 23:55:00'), 'ar'));
        $this->assertSame('غدًا', Dates::dayLabel(Carbon::parse('2026-12-05 08:00:00'), 'ar'));
        $this->assertSame('Today', Dates::dayLabel(Carbon::parse('2026-12-04 23:55:00'), 'en'));
        $this->assertSame('Tomorrow', Dates::dayLabel(Carbon::parse('2026-12-05 08:00:00'), 'en'));
        $this->assertStringContainsString('ديسمبر', Dates::dayLabel(Carbon::parse('2026-12-06 08:00:00'), 'ar'));
    }

    public function test_a_missing_date_is_a_dash_not_an_error(): void
    {
        $this->assertSame('—', Dates::dateTime(null, 'ar'));
        $this->assertSame('—', Dates::date(null, 'ar'));
    }

    public function test_a_date_in_another_year_carries_the_year_in_both_languages(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');

        $this->assertSame('الأحد 5 ديسمبر 2027', Dates::date(Carbon::parse('2027-12-05'), 'ar'));
        $this->assertSame('Sun 5 Dec 2027', Dates::date(Carbon::parse('2027-12-05'), 'en'));

        Carbon::setTestNow();
    }

    public function test_a_date_in_the_current_year_stays_as_it_was(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');

        $this->assertSame('السبت 5 ديسمبر', Dates::date(Carbon::parse('2026-12-05'), 'ar'));
        $this->assertSame('Sat 5 Dec', Dates::date(Carbon::parse('2026-12-05'), 'en'));

        Carbon::setTestNow();
    }
}
