<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\CaptureRequest;
use PayBridge\Domain\IdempotencyKey;
use PayBridge\Money\Currency;
use PayBridge\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CaptureRequestTest extends TestCase
{
    private static function eur(int $minor): Money
    {
        return Money::ofMinor($minor, Currency::of('EUR'));
    }

    private static function key(): IdempotencyKey
    {
        return IdempotencyKey::fromString('capture-42');
    }

    public function test_without_amount_is_full(): void
    {
        $request = new CaptureRequest('pi_1', self::key());

        self::assertTrue($request->isFull());
        self::assertNull($request->amount);
        self::assertSame('pi_1', $request->paymentId);
    }

    public function test_with_amount_is_partial(): void
    {
        $request = new CaptureRequest('pi_1', self::key(), self::eur(500));

        self::assertFalse($request->isFull());
        self::assertSame(500, $request->amount?->amount());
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

        new CaptureRequest('pi_1', self::key(), self::eur($minor));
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

        new CaptureRequest($paymentId, self::key());
    }
}
