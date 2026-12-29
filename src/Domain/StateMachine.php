<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Domain\Exception\InvalidTransition;

/**
 * The single source of truth for which status changes are legal.
 * Anything not listed here is forbidden.
 */
final readonly class StateMachine
{
    /**
     * @return list<PaymentStatus>
     */
    public function allowedFrom(PaymentStatus $from): array
    {
        return match ($from) {
            PaymentStatus::Pending => [
                PaymentStatus::RequiresAction,
                PaymentStatus::Authorized,
                PaymentStatus::Captured,
                PaymentStatus::Failed,
                PaymentStatus::Canceled,
            ],
            PaymentStatus::RequiresAction => [
                PaymentStatus::Authorized,
                PaymentStatus::Captured,
                PaymentStatus::Failed,
                PaymentStatus::Canceled,
            ],
            PaymentStatus::Authorized => [
                PaymentStatus::Captured,
                PaymentStatus::Canceled,
            ],
            PaymentStatus::Captured, PaymentStatus::PartiallyRefunded => [
                PaymentStatus::PartiallyRefunded,
                PaymentStatus::Refunded,
            ],
            PaymentStatus::Refunded,
            PaymentStatus::Failed,
            PaymentStatus::Canceled => [],
        };
    }

    public function canTransition(PaymentStatus $from, PaymentStatus $to): bool
    {
        return in_array($to, $this->allowedFrom($from), true);
    }

    public function assertTransition(PaymentStatus $from, PaymentStatus $to): void
    {
        if (!$this->canTransition($from, $to)) {
            throw InvalidTransition::between($from, $to);
        }
    }
}
