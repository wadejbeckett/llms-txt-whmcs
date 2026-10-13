<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/**
 * Formats a WHMCS price in one currency as a short English phrase: "R85 a month", "€9.50 a year",
 * "R1450 once", "free". Amounts are decimal strings (bcmath), never floats.
 */
final class PriceFormatter
{
    /** WHMCS billing cycles in the order its order form offers them, with their length in months. */
    public const CYCLES = [
        'monthly' => 1,
        'quarterly' => 3,
        'semiannually' => 6,
        'annually' => 12,
        'biennially' => 24,
        'triennially' => 36,
    ];

    private const WORDS = [
        'monthly' => 'a month',
        'quarterly' => 'a quarter',
        'semiannually' => 'every six months',
        'annually' => 'a year',
        'biennially' => 'every two years',
        'triennially' => 'every three years',
        'onetime' => 'once',
    ];

    /**
     * @param array{id:int, code:string, prefix:string, suffix:string, format:int} $currency
     */
    public function __construct(private array $currency, private bool $trimCents = true, private string $freeText = 'free')
    {
    }

    /** @return array{id:int, code:string, prefix:string, suffix:string, format:int} */
    public function currency(): array
    {
        return $this->currency;
    }

    public function phrase(Price $price): string
    {
        if ($price->cycle === 'free') {
            return $this->freeText;
        }
        return $this->money($price->amount) . ' ' . self::WORDS[$price->cycle];
    }

    public function money(string $amount): string
    {
        $amount = bcadd($amount, '0', 2);
        $negative = str_starts_with($amount, '-');
        $amount = ltrim($amount, '-');
        $format = $this->currency['format'];
        if ($format === 4) {
            $amount = bcadd(bcadd($amount, '0.5', 0), '0', 2); // format 4 has no decimals: round half up
        }
        [$whole, $cents] = explode('.', $amount) + [1 => '00'];
        $thousands = match ($format) {
            2, 4 => ',',
            3 => '.',
            default => '',
        };
        $decimal = $format === 3 ? ',' : '.';
        $whole = $thousands === '' ? $whole : strrev(implode($thousands, str_split(strrev($whole), 3)));
        if ($format === 4) {
            $number = $whole; // WHMCS format 4 shows no decimals
        } elseif ($this->trimCents && $cents === '00') {
            $number = $whole;
        } else {
            $number = $whole . $decimal . $cents;
        }
        return ($negative ? '-' : '') . $this->currency['prefix'] . $number . $this->currency['suffix'];
    }
}
