<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * A temporary failure: the same operation may succeed later.
 *
 * Retryable does not mean safe to retry blindly. Check isAmbiguous() first.
 */
interface RetryableException extends PaymentException
{
    /**
     * True when the provider may already have performed the operation.
     */
    public function isAmbiguous(): bool;
}
