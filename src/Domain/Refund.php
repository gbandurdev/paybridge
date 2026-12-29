<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Money\Money;

/**
 * A snapshot of one refund as the provider sees it.
 */
final readonly class Refund
{
    public function __construct(
        public string $id,
        public string $paymentId,
        public Money $amount,
        public RefundStatus $status,
    ) {
        Guard::notBlank($id, 'Refund id');
        Guard::notBlank($paymentId, 'Payment id');
        Guard::positive($amount, 'Refund amount');
    }
}
