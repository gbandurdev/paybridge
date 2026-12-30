<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\Refund;
use PayBridge\Domain\RefundStatus;
use PayBridge\Money\Currency;
use PayBridge\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RefundTest extends TestCase
{
    private static function eur(int $minor): Money
    {
        return Money::ofMinor($minor, Currency::of('EUR'));
    }

    public function test_valid_refund_keeps_values(): void
    {
        $refund = new Refund('re_1', 'pi_1', self::eur(300), RefundStatus::Succeeded);

        self::assertSame('re_1', $refund->id);
        self::assertSame('pi_1', $refund->paymentId);
        self::assertTrue($refund->amount->equals(self::eur(300)));
        self::assertSame(RefundStatus::Succeeded, $refund->status);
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

        new Refund('re_1', 'pi_1', self::eur($minor), RefundStatus::Pending);
    }

    /** @return iterable<string, array{string, string}> */
    public static function blankIds(): iterable
    {
        yield 'blank refund id' => ['', 'pi_1'];
        yield 'blank payment id' => ['re_1', ''];
    }

    #[DataProvider('blankIds')]
    public function test_rejects_blank_ids(string $id, string $paymentId): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Refund($id, $paymentId, self::eur(300), RefundStatus::Pending);
    }
}
