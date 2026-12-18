<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_whole_rupees_convert_to_paise(): void
    {
        $this->assertSame(250000, Money::toPaise('2500'));
        $this->assertSame(0, Money::toPaise('0'));
    }

    public function test_a_single_decimal_place_means_tenths_of_a_rupee(): void
    {
        // "1.5" is fifty paise, not five.
        $this->assertSame(150, Money::toPaise('1.5'));
        $this->assertSame(105, Money::toPaise('1.05'));
    }

    public function test_amounts_that_float_arithmetic_would_round_wrong_survive(): void
    {
        $this->assertSame(29, Money::toPaise('0.29'));
        $this->assertSame(11499, Money::toPaise('114.99'));
        $this->assertSame(100000000000, Money::toPaise('1000000000'));
    }

    public function test_separators_pasted_from_a_banking_app_are_tolerated(): void
    {
        $this->assertSame(250050, Money::toPaise('₹2,500.50'));
        $this->assertSame(250050, Money::toPaise(' 2 500.50 '));
    }

    public function test_negative_amounts_are_supported_for_trading_losses(): void
    {
        $this->assertSame(-200000, Money::toPaise('-2000'));
    }

    public function test_nonsense_is_rejected_rather_than_silently_zeroed(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toPaise('two thousand');
    }

    public function test_more_than_two_decimal_places_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toPaise('10.005');
    }

    public function test_paise_render_back_as_a_plain_decimal(): void
    {
        $this->assertSame('2500.50', Money::toRupees(250050));
        $this->assertSame('0.05', Money::toRupees(5));
        $this->assertSame('-2000.00', Money::toRupees(-200000));
    }

    public function test_display_uses_indian_digit_grouping(): void
    {
        $this->assertSame('₹1,23,456.78', Money::format(12345678));
        $this->assertSame('₹999.00', Money::format(99900));
        $this->assertSame('₹1,000.00', Money::format(100000));
        $this->assertSame('-₹500.00', Money::format(-50000));
    }

    public function test_a_round_trip_through_paise_is_lossless(): void
    {
        foreach (['0.01', '0.99', '7.35', '99999.99'] as $amount) {
            $this->assertSame($amount, Money::toRupees(Money::toPaise($amount)));
        }
    }
}
