<?php

declare(strict_types=1);

namespace App\Support;

/**
 * GST inside a GST-inclusive amount, in integer paise.
 *
 *   taxable = round(total × 10000 / (10000 + bps)),  gst = total − taxable
 *
 * so taxable + gst always equals what the customer paid, to the paisa.
 */
final readonly class GstSplit
{
    private function __construct(
        public int $rateBps,
        public int $taxablePaise,
        public int $gstPaise,
    ) {}

    public static function ofInclusive(int $totalPaise, int $rateBps): self
    {
        if ($rateBps <= 0 || $totalPaise <= 0) {
            return new self(0, max(0, $totalPaise), 0);
        }

        $divisor = 10000 + $rateBps;
        $taxable = intdiv($totalPaise * 10000 + intdiv($divisor, 2), $divisor);

        return new self($rateBps, $taxable, $totalPaise - $taxable);
    }

    /** @return array{gst_rate_bps: int, taxable_paise: int, gst_paise: int} */
    public function toAttributes(): array
    {
        return ['gst_rate_bps' => $this->rateBps, 'taxable_paise' => $this->taxablePaise, 'gst_paise' => $this->gstPaise];
    }

    /** CGST and SGST are each half; an odd paisa goes to CGST. @return array{0: int, 1: int} */
    public static function halves(int $gstPaise): array
    {
        $sgst = intdiv($gstPaise, 2);

        return [$gstPaise - $sgst, $sgst];
    }
}
