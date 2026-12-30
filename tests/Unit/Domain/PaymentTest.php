<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\Payment;
use PayBridge\Domain\PaymentStatus;
use PayBridge\Money\Currency;
use PayBridge\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentTest extends TestCase
{
    private static function eur(int $minor): Money
    {
        return Money::ofMinor($minor, Currency::of('EUR'));
    }

    private static function payment(
        PaymentStatus $status = PaymentStatus::Captured,
        int $amount = 1000,
        int $captured = 1000,
        int $refunded = 0,
        ?string $redirectUrl = null,
    ): Payment {
        return new Payment(
            'pi_1',
            $status,
            self::eur($amount),
            self::eur($captured),
            self::eur($refunded),
            $redirectUrl,
        );
    }

    /** @return iterable<string, array{PaymentStatus, int, int, int, ?string}> */
    public static function validStates(): iterable
    {
        yield 'pending' => [PaymentStatus::Pending, 1000, 0, 0, null];
        yield 'requires action' => [PaymentStatus::RequiresAction, 1000, 0, 0, 'https://3ds.bank/challenge'];
        yield 'authorized' => [PaymentStatus::Authorized, 1000, 0, 0, null];
        yield 'captured in full' => [PaymentStatus::Captured, 1000, 1000, 0, null];
        yield 'captured partially' => [PaymentStatus::Captured, 1000, 800, 0, null];
        yield 'partially refunded' => [PaymentStatus::PartiallyRefunded, 1000, 1000, 300, null];
        yield 'refunded' => [PaymentStatus::Refunded, 1000, 1000, 1000, null];
        yield 'failed' => [PaymentStatus::Failed, 1000, 0, 0, null];
        yield 'canceled' => [PaymentStatus::Canceled, 1000, 0, 0, null];
    }

    #[DataProvider('validStates')]
    public function test_valid_states_are_accepted(
        PaymentStatus $status,
        int $amount,
        int $captured,
        int $refunded,
        ?string $redirectUrl,
    ): void {
        $payment = self::payment($status, $amount, $captured, $refunded, $redirectUrl);

        self::assertSame($status, $payment->status);
        self::assertSame($amount, $payment->amount->amount());
        self::assertSame($captured, $payment->capturedAmount->amount());
        self::assertSame($refunded, $payment->refundedAmount->amount());
        self::assertSame($redirectUrl, $payment->redirectUrl);
    }

    public function test_rejects_blank_id(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Payment(' ', PaymentStatus::Pending, self::eur(1000), self::eur(0), self::eur(0));
    }

    public function test_rejects_non_positive_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::payment(PaymentStatus::Pending, amount: 0, captured: 0);
    }

    public function test_rejects_mixed_currencies(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Payment(
            'pi_1',
            PaymentStatus::Captured,
            self::eur(1000),
            Money::ofMinor(1000, Currency::of('USD')),
            self::eur(0),
        );
    }

    public function test_rejects_captured_more_than_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::payment(PaymentStatus::Captured, amount: 1000, captured: 1001);
    }

    public function test_rejects_refunded_more_than_captured(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::payment(PaymentStatus::PartiallyRefunded, amount: 1000, captured: 500, refunded: 600);
    }

    public function test_rejects_negative_refunded(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::payment(PaymentStatus::Captured, refunded: -1);
    }

    /** @return iterable<string, array{PaymentStatus, int, int, int}> */
    public static function statusesNotMatchingAmounts(): iterable
    {
        yield 'refunded with nothing refunded' => [PaymentStatus::Refunded, 1000, 1000, 0];
        yield 'captured with nothing captured' => [PaymentStatus::Captured, 1000, 0, 0];
        yield 'captured with a refund' => [PaymentStatus::Captured, 1000, 1000, 100];
        yield 'partially refunded but fully refunded' => [PaymentStatus::PartiallyRefunded, 1000, 1000, 1000];
        yield 'authorized with money captured' => [PaymentStatus::Authorized, 1000, 500, 0];
        yield 'failed with money captured' => [PaymentStatus::Failed, 1000, 1000, 0];
    }

    #[DataProvider('statusesNotMatchingAmounts')]
    public function test_rejects_status_not_matching_amounts(
        PaymentStatus $status,
        int $amount,
        int $captured,
        int $refunded,
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        self::payment($status, $amount, $captured, $refunded);
    }

    /** @return iterable<string, array{?string}> */
    public static function missingRedirectUrls(): iterable
    {
        yield 'null' => [null];
        yield 'blank' => ['  '];
    }

    #[DataProvider('missingRedirectUrls')]
    public function test_requires_action_needs_redirect_url(?string $redirectUrl): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::payment(PaymentStatus::RequiresAction, captured: 0, redirectUrl: $redirectUrl);
    }

    public function test_other_statuses_must_not_have_redirect_url(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::payment(PaymentStatus::Pending, captured: 0, redirectUrl: 'https://3ds.bank/challenge');
    }

    public function test_refundable_amount(): void
    {
        $partlyRefunded = self::payment(PaymentStatus::PartiallyRefunded, captured: 1000, refunded: 300);
        $captured = self::payment(PaymentStatus::Captured, captured: 1000);

        self::assertSame(700, $partlyRefunded->refundableAmount()->amount());
        self::assertSame(1000, $captured->refundableAmount()->amount());
    }

    public function test_is_terminal_follows_status(): void
    {
        self::assertTrue(self::payment(PaymentStatus::Refunded, refunded: 1000)->isTerminal());
        self::assertFalse(self::payment(PaymentStatus::Captured)->isTerminal());
    }
}
