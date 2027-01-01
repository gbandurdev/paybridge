<?php

declare(strict_types=1);

namespace PayBridge\Domain\Exception;

use PayBridge\Domain\PaymentStatus;
use PayBridge\Exception\PaymentException;

final class InvalidTransition extends \LogicException implements PaymentException
{
    public static function between(PaymentStatus $from, PaymentStatus $to): self
    {
        return new self(sprintf(
            'Cannot move payment from %s to %s.',
            $from->name,
            $to->name,
        ));
    }
}
