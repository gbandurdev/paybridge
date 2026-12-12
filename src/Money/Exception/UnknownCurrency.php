<?php

declare(strict_types=1);

namespace PayBridge\Money\Exception;

final class UnknownCurrency extends \InvalidArgumentException
{
    public static function forCode(string $code): self
    {
        return new self(sprintf('Unknown currency code "%s".', $code));
    }
}
