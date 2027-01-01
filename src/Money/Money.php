<?php

declare(strict_types=1);

namespace PayBridge\Money;

use PayBridge\Money\Exception\AmountOverflow;
use PayBridge\Money\Exception\CurrencyMismatch;
use PayBridge\Money\Exception\InvalidAmount;
use PayBridge\Exception\InvalidRequest;

/**
 * An exact amount of money: an integer number of minor units plus a currency.
 * The amount is kept inside -PHP_INT_MAX..PHP_INT_MAX so negation never overflows.
 */
final readonly class Money
{
    private function __construct(
        private int $amount,
        private Currency $currency,
    ) {}

    // ── Creating ─────────────────────────────────────────────

    public static function ofMinor(int $amount, Currency $currency): self
    {
        if ($amount === PHP_INT_MIN) {
            throw AmountOverflow::create();
        }

        return new self($amount, $currency);
    }

    public static function fromDecimal(string $amount, Currency $currency): self
    {
        if (preg_match('/^(-)?(\d+)(?:\.(\d+))?\z/', $amount, $parts, PREG_UNMATCHED_AS_NULL) !== 1) {
            throw InvalidAmount::malformed($amount);
        }

        $negative = $parts[1] !== null;
        $whole = (string) $parts[2];
        $fraction = $parts[3] ?? '';
        $exponent = $currency->exponent();

        if (strlen($fraction) > $exponent) {
            throw InvalidAmount::tooManyDecimals($amount, $currency->code(), $exponent);
        }

        $digits = $whole . str_pad($fraction, $exponent, '0');

        $value = 0;
        foreach (str_split($digits) as $char) {
            $digit = (int) $char;
            if ($value > intdiv(PHP_INT_MAX - $digit, 10)) {
                throw AmountOverflow::create();
            }
            $value = $value * 10 + $digit;
        }

        return new self($negative ? -$value : $value, $currency);
    }

    // ── Reading ──────────────────────────────────────────────

    public function amount(): int
    {
        return $this->amount;
    }

    public function currency(): Currency
    {
        return $this->currency;
    }

    public function toDecimal(): string
    {
        $sign = $this->amount < 0 ? '-' : '';
        $digits = (string) abs($this->amount);
        $exponent = $this->currency->exponent();

        if ($exponent === 0) {
            return $sign . $digits;
        }

        $digits = str_pad($digits, $exponent + 1, '0', STR_PAD_LEFT);

        return $sign . substr($digits, 0, -$exponent) . '.' . substr($digits, -$exponent);
    }

    // ── Arithmetic (always returns a NEW Money) ──────────────

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        $a = $this->amount;
        $b = $other->amount;

        if (($b > 0 && $a > PHP_INT_MAX - $b) || ($b < 0 && $a < -PHP_INT_MAX - $b)) {
            throw AmountOverflow::create();
        }

        return new self($a + $b, $this->currency);
    }

    public function subtract(self $other): self
    {
        return $this->add($other->negate());
    }

    public function negate(): self
    {
        return new self(-$this->amount, $this->currency);
    }

    /**
     * Splits this amount by the given ratios without losing or creating a single minor unit.
     *
     * @return list<self>
     */
    public function allocate(int ...$ratios): array
    {
        $ratios = array_values($ratios);

        if ($ratios === []) {
            throw new InvalidRequest('At least one ratio is required.');
        }

        $total = 0;
        foreach ($ratios as $ratio) {
            if ($ratio < 0) {
                throw new InvalidRequest('Ratios must not be negative.');
            }
            if ($total > PHP_INT_MAX - $ratio) {
                throw AmountOverflow::create();
            }
            $total += $ratio;
        }

        if ($total === 0) {
            throw new InvalidRequest('At least one ratio must be greater than zero.');
        }

        // 1. Every part gets its share, rounded towards zero.
        $shares = [];
        $allocated = 0;
        foreach ($ratios as $ratio) {
            if ($ratio > 0 && abs($this->amount) > intdiv(PHP_INT_MAX, $ratio)) {
                throw AmountOverflow::create();
            }
            $share = intdiv($this->amount * $ratio, $total);
            $shares[] = $share;
            $allocated += $share;
        }

        // 2. Hand out what is left, one minor unit at a time, from the first part.
        $remainder = $this->amount - $allocated;
        $step = $remainder > 0 ? 1 : -1;
        foreach ($ratios as $i => $ratio) {
            if ($remainder === 0) {
                break;
            }
            if ($ratio === 0) {
                continue;
            }
            $shares[$i] += $step;
            $remainder -= $step;
        }

        return array_values(
            array_map(fn(int $share): self => new self($share, $this->currency), $shares),
        );
    }

    // ── Comparing ────────────────────────────────────────────

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount
            && $this->currency->equals($other->currency);
    }

    /** @return -1|0|1 */
    public function compare(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->amount <=> $other->amount;
    }

    public function greaterThan(self $other): bool
    {
        return $this->compare($other) === 1;
    }

    public function lessThan(self $other): bool
    {
        return $this->compare($other) === -1;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    // ── Internal helpers ─────────────────────────────────────

    private function assertSameCurrency(self $other): void
    {
        if (!$this->currency->equals($other->currency)) {
            throw CurrencyMismatch::between($this->currency->code(), $other->currency->code());
        }
    }
}
