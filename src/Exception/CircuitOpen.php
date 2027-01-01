<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * We refused to call the gateway because it has been failing. Nothing was sent.
 */
final class CircuitOpen extends \RuntimeException implements PaymentException
{
    public static function forGateway(string $gateway): self
    {
        return new self(sprintf('Circuit for gateway "%s" is open; the request was not sent.', $gateway));
    }
}
