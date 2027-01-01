<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\PaymentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentStatusTest extends TestCase
{
    private const array TERMINAL = [
        PaymentStatus::Refunded,
        PaymentStatus::Failed,
        PaymentStatus::Canceled,
    ];

    /** @return iterable<string, array{PaymentStatus, bool}> */
    public static function allStatuses(): iterable
    {
        foreach (PaymentStatus::cases() as $status) {
            yield $status->name => [$status, in_array($status, self::TERMINAL, true)];
        }
    }

    #[DataProvider('allStatuses')]
    public function test_is_terminal(PaymentStatus $status, bool $expected): void
    {
        self::assertSame($expected, $status->isTerminal());
    }

    public function test_backed_values_are_stable(): void
    {
        self::assertSame(PaymentStatus::RequiresAction, PaymentStatus::from('requires_action'));
        self::assertSame(PaymentStatus::PartiallyRefunded, PaymentStatus::from('partially_refunded'));
        self::assertSame('captured', PaymentStatus::Captured->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownStatuses(): iterable
    {
        yield 'unknown word' => ['unknown'];
        yield 'wrong case' => ['CAPTURED'];
        yield 'empty string' => [''];
    }

    #[DataProvider('unknownStatuses')]
    public function test_try_from_returns_null_for_unknown_value(string $value): void
    {
        self::assertNull(PaymentStatus::tryFrom($value));
    }
}
