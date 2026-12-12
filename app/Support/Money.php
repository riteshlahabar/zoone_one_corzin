<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * An immutable money value held as integer paise.
 *
 * Never store or compute currency as a float. 100 paise = 1 rupee.
 */
final class Money implements JsonSerializable, Stringable
{
    private function __construct(public readonly int $paise) {}

    public static function fromPaise(int $paise): self
    {
        return new self($paise);
    }

    /**
     * Accepts a rupee amount typed by a human ("1234.50", 1234.5, 1234).
     * Rounds half-up to the nearest paisa, then never touches a float again.
     */
    public static function fromRupees(int|float|string $rupees): self
    {
        if (is_string($rupees)) {
            $rupees = trim(str_replace([',', ' ', "\u{20B9}"], '', $rupees));

            if ($rupees === '' || ! is_numeric($rupees)) {
                throw new InvalidArgumentException("Not a rupee amount: {$rupees}");
            }
        }

        return new self((int) round((float) $rupees * 100));
    }

    /**
     * An amount stored in a DECIMAL rupee column ("499.50", 499.5 or 499),
     * read exactly: decimal strings never pass through a float.
     */
    public static function fromDecimal(int|float|string $rupees): self
    {
        $text = is_string($rupees) ? trim($rupees) : number_format((float) $rupees, 2, '.', '');
        $negative = str_starts_with($text, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($text, '-+'), 2), 2, '');
        $paise = (int) $whole * 100 + (int) substr(str_pad($fraction, 2, '0'), 0, 2);

        return new self($negative ? -$paise : $paise);
    }

    /** Rupees for a DECIMAL(12,2) column, exact: 49950 paise → "499.50". */
    public function toDecimal(): string
    {
        $abs = abs($this->paise);

        return ($this->paise < 0 ? '-' : '').intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->paise + $other->paise);
    }

    public function subtract(self $other): self
    {
        return new self($this->paise - $other->paise);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->paise * $quantity);
    }

    /**
     * A percentage of this amount, rounded half-up to the paisa.
     * Used for commission and tax, so the rounding rule lives in one place.
     */
    public function percentOf(float $percent): self
    {
        return new self((int) round($this->paise * $percent / 100));
    }

    public function isZero(): bool
    {
        return $this->paise === 0;
    }

    public function isNegative(): bool
    {
        return $this->paise < 0;
    }

    public function equals(self $other): bool
    {
        return $this->paise === $other->paise;
    }

    public function greaterThan(self $other): bool
    {
        return $this->paise > $other->paise;
    }

    public function toPaise(): int
    {
        return $this->paise;
    }

    /** Rupees as a string, for display or export only. Never for arithmetic. */
    public function toRupees(): string
    {
        return number_format($this->paise / 100, 2, '.', '');
    }

    /** Indian-grouped display: 12,34,567.89 */
    public function format(bool $symbol = true): string
    {
        $negative = $this->paise < 0;
        $absolute = abs($this->paise);

        $whole = intdiv($absolute, 100);
        $fraction = str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);

        $grouped = $this->groupIndian($whole);
        $prefix = ($negative ? '-' : '').($symbol ? "\u{20B9}" : '');

        return "{$prefix}{$grouped}.{$fraction}";
    }

    /** Last three digits, then pairs: 1234567 becomes 12,34,567 */
    private function groupIndian(int $whole): string
    {
        $digits = (string) $whole;

        if (strlen($digits) <= 3) {
            return $digits;
        }

        $last3 = substr($digits, -3);
        $rest = substr($digits, 0, -3);

        return preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;
    }

    public function jsonSerialize(): int
    {
        return $this->paise;
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
