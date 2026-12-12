<?php

declare(strict_types=1);

namespace PayBridge\Money\Exception;

final class AmountOverflow extends \InvalidArgumentException
{
    public static function create(): self
    {
        return new self(sprintf('Amount is outside the supported range of ±%d minor units.', PHP_INT_MAX));
    }
}
