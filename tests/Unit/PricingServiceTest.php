<?php

namespace Tests\Unit;

use App\Services\PricingService;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    /**
     * A basic unit test example.
     */
    public function test_percentage_brokerage_and_tax_are_calculated_in_minor_units(): void
    {
        $result = (new PricingService)->calculate(1_000_000, 'percentage', 1500, 25_000, 50_000, 1800);

        $this->assertSame(150_000, $result['brokerage_amount']);
        $this->assertSame(1_225_000, $result['subtotal']);
        $this->assertSame(220_500, $result['tax_amount']);
        $this->assertSame(1_445_500, $result['total_amount']);
    }

    public function test_fixed_brokerage_is_supported(): void
    {
        $result = (new PricingService)->calculate(500_000, 'fixed', 75_000);
        $this->assertSame(575_000, $result['total_amount']);
    }
}
