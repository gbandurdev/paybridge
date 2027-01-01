<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * A failure that happened while talking to a payment provider.
 */
abstract class ProviderException extends \RuntimeException implements PaymentException
{
    protected function __construct(
        string $message,
        public readonly string $provider,
        public readonly ?string $providerCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
