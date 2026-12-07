<?php

namespace Tests\Unit;

use App\Support\JalaliDate;
use Tests\TestCase;

class JalaliDateTest extends TestCase
{
    public function test_single_digit_hour_is_accepted(): void
    {
        $parsed = JalaliDate::parseDateTime('1405/09/15 6:00');

        $this->assertNotNull($parsed);
        $this->assertSame('2026-12-06 06:00:00', $parsed->toDateTimeString());
    }

    public function test_out_of_range_days_and_months_are_rejected(): void
    {
        $this->assertNull(JalaliDate::parse('1405/10/00'));
        $this->assertNull(JalaliDate::parse('1405/13/01'));
        $this->assertNull(JalaliDate::parseDateTime('1405/10/10 24:00'));
    }

    public function test_persian_digits_are_normalized(): void
    {
        $parsed = JalaliDate::parse('۱۴۰۵/۰۹/۱۵');

        $this->assertNotNull($parsed);
        $this->assertSame('2026-12-06', $parsed->format('Y-m-d'));
    }
}
