<?php

declare(strict_types=1);

namespace PayBridge\Domain;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case RequiresAction = 'requires_action';
    case Authorized = 'authorized';
    case Captured = 'captured';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Failed = 'failed';
    case Canceled = 'canceled';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Refunded, self::Failed, self::Canceled => true,
            self::Pending,
            self::RequiresAction,
            self::Authorized,
            self::Captured,
            self::PartiallyRefunded => false,
        };
    }
}
