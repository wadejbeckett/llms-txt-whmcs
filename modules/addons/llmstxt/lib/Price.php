<?php

// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace LlmsTxt;

/** One product's headline price: the first enabled cycle, or one-time, or free. */
final class Price
{
    /** @param 'monthly'|'quarterly'|'semiannually'|'annually'|'biennially'|'triennially'|'onetime'|'free' $cycle */
    public function __construct(public readonly string $amount, public readonly string $cycle)
    {
    }

    /**
     * WHMCS stores a disabled cycle as -1.00; one-time prices sit in the monthly column.
     *
     * @param array<string,string> $cycles cycle => amount, as stored in tblpricing
     */
    public static function fromPricing(string $payType, array $cycles): ?self
    {
        if ($payType === 'free') {
            return new self('0.00', 'free');
        }
        if ($payType === 'onetime') {
            $amount = $cycles['monthly'] ?? null;
            return $amount !== null && bccomp($amount, '0', 2) >= 0 ? new self(bcadd($amount, '0', 2), 'onetime') : null;
        }
        foreach (array_keys(PriceFormatter::CYCLES) as $cycle) {
            $amount = $cycles[$cycle] ?? null;
            if ($amount !== null && bccomp($amount, '0', 2) >= 0) {
                return new self(bcadd($amount, '0', 2), $cycle);
            }
        }
        return null;
    }

    /** For "from" prices: monthly equivalent of a recurring price; one-time and free compare by amount. */
    public function monthlyEquivalent(): string
    {
        $months = PriceFormatter::CYCLES[$this->cycle] ?? 1;
        return bcdiv($this->amount, (string) $months, 4);
    }
}
