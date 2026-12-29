<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Money\Money;

/**
 * Small shared validation helpers for the domain objects.
 *
 * @internal
 */
final class Guard
{
    public static function positive(Money $amount, string $field): void
    {
        if (!$amount->isPositive()) {
            throw new \InvalidArgumentException(sprintf(
                '%s must be positive, got %s %s.',
                $field,
                $amount->toDecimal(),
                $amount->currency()->code(),
            ));
        }
    }

    public static function notBlank(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException(sprintf('%s must not be empty.', $field));
        }
    }
}
