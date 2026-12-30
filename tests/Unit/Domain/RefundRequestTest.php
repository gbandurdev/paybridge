<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\IdempotencyKey;
use PayBridge\Domain\RefundRequest;
use PayBridge\Money\Currency;
use PayBridge\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RefundRequestTest extends TestCase
{
    private static function eur(int $minor): Money
    {
        return Money::ofMinor($minor, Currency::of('EUR'));
    }

    private static function key(): IdempotencyKey
    {
        return IdempotencyKey::fromString('refund-42');
    }

    public function test_without_amount_is_full(): void
    {
        $request = new RefundRequest('pi_1', self::key());

        self::assertTrue($request->isFull());
        self::assertNull($request->amount);
    }

    public function test_with_amount_is_partial(): void
    {
        $request = new RefundRequest('pi_1', self::key(), self::eur(300));

        self::assertFalse($request->isFull());
        self::assertSame(300, $request->amount?->amount());
    }

    public function test_keeps_reason(): void
    {
        $withReason = new RefundRequest('pi_1', self::key(), reason: 'requested_by_customer');
        $withoutReason = new RefundRequest('pi_1', self::key());

        self::assertSame('requested_by_customer', $withReason->reason);
        self::assertNull($withoutReason->reason);
    }

    /** @return iterable<string, array{int}> */
    public static function nonPositiveAmounts(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    #[DataProvider('nonPositiveAmounts')]
    public function test_rejects_non_positive_amount(int $minor): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RefundRequest('pi_1', self::key(), self::eur($minor));
    }

    /** @return iterable<string, array{string}> */
    public static function blankStrings(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['  '];
    }

    #[DataProvider('blankStrings')]
    public function test_rejects_blank_payment_id(string $paymentId): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RefundRequest($paymentId, self::key());
    }
}
