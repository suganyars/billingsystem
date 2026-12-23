<?php

namespace App\Services;

class BillingCalculator
{
    public function line(
        string $price,
        int $included,
        string $rate,
        int $used,
        int $days,
        int $monthDays,
        bool $prorateBase = false,
        bool $prorateAllowance = false
    ): array {
        $base = $prorateBase
            ? $this->round(bcdiv(bcmul($price, (string) $days, 6), (string) $monthDays, 6))
            : $this->round($price);

        $allowance = $prorateAllowance ? intdiv($included * $days, $monthDays) : $included;
        $extra = max(0, $used - $allowance);

        // Price of one included unit, charged for each extra unit
        $unitPrice = $included > 0 ? bcdiv($price, (string) $included, 6) : '0';
        $extraBase = $this->round(bcmul($unitPrice, (string) $extra, 6));

        $overage = $this->round(bcmul($rate, (string) $extra, 6));

        return compact('base', 'allowance', 'extra', 'extraBase', 'overage');
    }
    private function round(string $amount): string
    {
        return bcadd($amount, '0.005', 2); // half-up, for positive amounts
    }
}