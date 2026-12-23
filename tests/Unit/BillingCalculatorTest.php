<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\BillingCalculator;
class BillingCalculatorTest extends TestCase
{
    /**
     * A basic unit test example.
     */
    public function test_example(): void
    {
        $this->assertTrue(true);
    }
    public function test_proration_and_overage(): void
    {
        $c = new BillingCalculator;

        $half = $c->line('1000', 10000, '0.10', 7000, 15, 30);
        $this->assertSame(['500.00', '200.00'], [$half['base'], $half['overage']]);

        $this->assertSame(0, $c->line('1000', 10000, '0.10', 10000, 30, 30)['extra']);
        $this->assertSame(1, $c->line('1000', 10000, '0.10', 10001, 30, 30)['extra']);
    }
}
