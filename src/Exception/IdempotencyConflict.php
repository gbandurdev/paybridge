<?php

declare(strict_types=1);

namespace PayBridge\Exception;

use PayBridge\Domain\IdempotencyKey;

/**
 * The same idempotency key was used again with different request data.
 */
final class IdempotencyConflict extends \LogicException implements PaymentException
{
    public static function forKey(IdempotencyKey $key): self
    {
        return new self(sprintf(
            'Idempotency key "%s" was already used with different request data.',
            $key->value(),
        ));
    }
}
