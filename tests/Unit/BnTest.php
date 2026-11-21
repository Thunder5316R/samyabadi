<?php

namespace Tests\Unit;

use App\Support\Bn;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class BnTest extends TestCase
{
    public function test_digits(): void
    {
        $this->assertSame('২০২৬-১১-২১', Bn::digits('2026-11-21'));
    }

    public function test_bangla_calendar_known_dates(): void
    {
        $cases = [
            ['2026-04-14', 1, 0, 1433],   // Pohela Boishakh
            ['2026-11-21', 6, 7, 1433],   // ৬ অগ্রহায়ণ
            ['2026-02-21', 8, 10, 1432],  // ৮ ফাল্গুন: the 2019 reform fixes Ekushey on 8 Falgun
            ['2026-12-16', 1, 8, 1433],   // ১ পৌষ (Victory Day)
            ['2026-03-26', 12, 11, 1432], // ১২ চৈত্র (Independence Day)
        ];
        foreach ($cases as [$date, $d, $m, $y]) {
            $this->assertSame(['day' => $d, 'month' => $m, 'year' => $y], Bn::banglaDate(Carbon::parse($date.' 12:00', 'Asia/Dhaka')), $date);
        }
    }

    public function test_clock_uses_dhaka_time(): void
    {
        $this->assertSame('বিকেল ৪:৩৬', Bn::clock(Carbon::parse('2026-11-21 10:36', 'UTC')));
        $this->assertSame('রাত ১১:০৫', Bn::clock(Carbon::parse('2026-11-21 17:05', 'UTC')));
    }
}
