<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * The gateway does not offer this operation at all.
 */
final class UnsupportedOperation extends \LogicException implements PaymentException
{
    public static function forGateway(string $gateway, string $operation): self
    {
        return new self(sprintf('Gateway "%s" does not support "%s".', $gateway, $operation));
    }
}
