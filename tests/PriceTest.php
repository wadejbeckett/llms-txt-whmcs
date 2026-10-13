<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt\Tests;

use LlmsTxt\Price;
use LlmsTxt\PriceFormatter;
use LlmsTxt\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class PriceTest extends TestCase
{
    public function testFirstEnabledCycleWins(): void
    {
        $p = Price::fromPricing('recurring', Fixtures::cycles('-1.00', '-1.00', '-1.00', '935.00'));
        self::assertNotNull($p);
        self::assertSame(['935.00', 'annually'], [$p->amount, $p->cycle]);
        self::assertSame('77.9166', $p->monthlyEquivalent());
    }

    public function testZeroIsAPriceAndMinusOneIsDisabled(): void
    {
        self::assertSame('monthly', Price::fromPricing('recurring', Fixtures::cycles('0.00'))?->cycle);
        self::assertNull(Price::fromPricing('recurring', Fixtures::cycles('-1.00')));
        self::assertNull(Price::fromPricing('recurring', []));
    }

    public function testOneTimeAndFree(): void
    {
        self::assertSame('onetime', Price::fromPricing('onetime', Fixtures::cycles('1450.00'))?->cycle);
        self::assertSame('free', Price::fromPricing('free', [])?->cycle);
    }

    public function testFormats(): void
    {
        $c = ['id' => 1, 'code' => 'X', 'prefix' => 'R', 'suffix' => '', 'format' => 1];
        self::assertSame('R85 a month', (new PriceFormatter($c))->phrase(new Price('85.00', 'monthly')));
        self::assertSame('R85.00 a month', (new PriceFormatter($c, false))->phrase(new Price('85.00', 'monthly')));
        self::assertSame('R1450.50 once', (new PriceFormatter($c))->phrase(new Price('1450.50', 'onetime')));
        self::assertSame('free', (new PriceFormatter($c))->phrase(new Price('0.00', 'free')));
        self::assertSame('quoted', (new PriceFormatter($c, true, 'quoted'))->phrase(new Price('0.00', 'free')));
        self::assertSame('$1,234.50 a year', (new PriceFormatter(['format' => 2, 'prefix' => '$'] + $c))->phrase(new Price('1234.50', 'annually')));
        self::assertSame('1.234,50 EUR every two years', (new PriceFormatter(['format' => 3, 'prefix' => '', 'suffix' => ' EUR'] + $c))->phrase(new Price('1234.50', 'biennially')));
        self::assertSame('R1,235 a quarter', (new PriceFormatter(['format' => 4] + $c, false))->phrase(new Price('1234.50', 'quarterly')));
        self::assertSame('R1,234,567 every six months', (new PriceFormatter(['format' => 2] + $c))->phrase(new Price('1234567.00', 'semiannually')));
    }
}
