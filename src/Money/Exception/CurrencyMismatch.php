<?php

declare(strict_types=1);

namespace PayBridge\Money\Exception;

final class CurrencyMismatch extends \InvalidArgumentException
{
    public static function between(string $a, string $b): self
    {
        return new self(sprintf('Cannot combine %s and %s.', $a, $b));
    }
}
