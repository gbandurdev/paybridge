<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Money\Money;

/**
 * "Give money back." A null amount means refund everything that is still refundable.
 */
final readonly class RefundRequest
{
    public function __construct(
        public string $paymentId,
        public IdempotencyKey $idempotencyKey,
        public ?Money $amount = null,
        public ?string $reason = null,
    ) {
        Guard::notBlank($paymentId, 'Payment id');

        if ($amount !== null) {
            Guard::positive($amount, 'Refund amount');
        }
    }

    public function isFull(): bool
    {
        return $this->amount === null;
    }
}
