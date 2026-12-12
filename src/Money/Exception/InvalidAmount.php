<?php

declare(strict_types=1);

namespace PayBridge\Money\Exception;

final class InvalidAmount extends \InvalidArgumentException
{
    public static function malformed(string $amount): self
    {
        return new self(sprintf('"%s" is not a valid decimal amount.', $amount));
    }

    public static function tooManyDecimals(string $amount, string $currency, int $exponent): self
    {
        return new self(sprintf(
            '"%s" has more than %d decimal places allowed for %s.',
            $amount,
            $exponent,
            $currency,
        ));
    }
}
