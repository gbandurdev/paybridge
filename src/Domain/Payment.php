<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Money\Money;

/**
 * A snapshot of a payment as the provider sees it. Always internally consistent.
 */
final readonly class Payment
{
    public function __construct(
        public string $id,
        public PaymentStatus $status,
        public Money $amount,
        public Money $capturedAmount,
        public Money $refundedAmount,
        public ?string $redirectUrl = null,
    ) {
        Guard::notBlank($id, 'Payment id');
        Guard::positive($amount, 'Payment amount');

        $this->assertSameCurrency();
        $this->assertAmountsInOrder();
        $this->assertStatusMatchesAmounts();
        $this->assertRedirectUrlMatchesStatus();
    }

    public function refundableAmount(): Money
    {
        return $this->capturedAmount->subtract($this->refundedAmount);
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    private function assertSameCurrency(): void
    {
        $currency = $this->amount->currency();

        if (!$this->capturedAmount->currency()->equals($currency)
            || !$this->refundedAmount->currency()->equals($currency)) {
            throw new \InvalidArgumentException('All payment amounts must use the same currency.');
        }
    }

    /** 0 <= refunded <= captured <= amount */
    private function assertAmountsInOrder(): void
    {
        if ($this->refundedAmount->isNegative()) {
            throw new \InvalidArgumentException('Refunded amount must not be negative.');
        }

        if ($this->refundedAmount->greaterThan($this->capturedAmount)) {
            throw new \InvalidArgumentException('Refunded amount must not exceed captured amount.');
        }

        if ($this->capturedAmount->greaterThan($this->amount)) {
            throw new \InvalidArgumentException('Captured amount must not exceed payment amount.');
        }
    }

    private function assertStatusMatchesAmounts(): void
    {
        $captured = $this->capturedAmount;
        $refunded = $this->refundedAmount;

        $consistent = match ($this->status) {
            PaymentStatus::Pending,
            PaymentStatus::RequiresAction,
            PaymentStatus::Authorized,
            PaymentStatus::Failed,
            PaymentStatus::Canceled => $captured->isZero() && $refunded->isZero(),
            PaymentStatus::Captured => $captured->isPositive() && $refunded->isZero(),
            PaymentStatus::PartiallyRefunded => $refunded->isPositive() && $refunded->lessThan($captured),
            PaymentStatus::Refunded => $refunded->isPositive() && $refunded->equals($captured),
        };

        if (!$consistent) {
            throw new \InvalidArgumentException(sprintf(
                'Status %s does not match captured %s / refunded %s.',
                $this->status->name,
                $captured->toDecimal(),
                $refunded->toDecimal(),
            ));
        }
    }

    private function assertRedirectUrlMatchesStatus(): void
    {
        $needsRedirect = $this->status === PaymentStatus::RequiresAction;

        if ($needsRedirect && ($this->redirectUrl === null || trim($this->redirectUrl) === '')) {
            throw new \InvalidArgumentException('A payment that requires action must have a redirect URL.');
        }

        if (!$needsRedirect && $this->redirectUrl !== null) {
            throw new \InvalidArgumentException('Only a payment that requires action may have a redirect URL.');
        }
    }
}
