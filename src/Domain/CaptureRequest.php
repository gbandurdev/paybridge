<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Money\Money;

/**
 * "Take the money I reserved earlier." A null amount means capture everything.
 */
final readonly class CaptureRequest
{
    public function __construct(
        public string $paymentId,
        public IdempotencyKey $idempotencyKey,
        public ?Money $amount = null,
    ) {
        Guard::notBlank($paymentId, 'Payment id');

        if ($amount !== null) {
            Guard::positive($amount, 'Capture amount');
        }
    }

    public function isFull(): bool
    {
        return $this->amount === null;
    }
}
