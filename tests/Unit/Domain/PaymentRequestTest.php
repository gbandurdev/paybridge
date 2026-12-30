<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\IdempotencyKey;
use PayBridge\Domain\PaymentRequest;
use PayBridge\Money\Currency;
use PayBridge\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaymentRequestTest extends TestCase
{
    private static function eur(int $minor): Money
    {
        return Money::ofMinor($minor, Currency::of('EUR'));
    }

    private static function key(): IdempotencyKey
    {
        return IdempotencyKey::fromString('order-42');
    }

    public function test_valid_request_keeps_values(): void
    {
        $request = new PaymentRequest(
            amount: self::eur(1050),
            idempotencyKey: self::key(),
            paymentMethod: 'pm_123',
            capture: false,
            description: 'Order #42',
            returnUrl: 'https://shop.ge/return',
            metadata: ['order' => '42'],
        );

        self::assertTrue($request->amount->equals(self::eur(1050)));
        self::assertTrue($request->idempotencyKey->equals(self::key()));
        self::assertSame('pm_123', $request->paymentMethod);
        self::assertFalse($request->capture);
        self::assertSame('Order #42', $request->description);
        self::assertSame('https://shop.ge/return', $request->returnUrl);
        self::assertSame(['order' => '42'], $request->metadata);
    }

    public function test_defaults(): void
    {
        $request = new PaymentRequest(self::eur(100), self::key(), 'pm_123');

        self::assertTrue($request->capture);
        self::assertNull($request->description);
        self::assertNull($request->returnUrl);
        self::assertSame([], $request->metadata);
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

        new PaymentRequest(self::eur($minor), self::key(), 'pm_123');
    }

    /** @return iterable<string, array{string}> */
    public static function blankStrings(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
    }

    #[DataProvider('blankStrings')]
    public function test_rejects_blank_payment_method(string $paymentMethod): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PaymentRequest(self::eur(100), self::key(), $paymentMethod);
    }

    /** @return iterable<string, array{string}> */
    public static function validReturnUrls(): iterable
    {
        yield 'https' => ['https://shop.ge/return'];
        yield 'localhost http' => ['http://localhost:8000/r'];
        yield 'loopback http' => ['http://127.0.0.1/r'];
    }

    #[DataProvider('validReturnUrls')]
    public function test_accepts_valid_return_url(string $url): void
    {
        $request = new PaymentRequest(self::eur(100), self::key(), 'pm_123', returnUrl: $url);

        self::assertSame($url, $request->returnUrl);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidReturnUrls(): iterable
    {
        yield 'not a url' => ['not a url'];
        yield 'ftp scheme' => ['ftp://x.com'];
        yield 'relative path' => ['/relative'];
        yield 'plain http on public host' => ['http://evil.com'];
        yield 'https without host' => ['https://'];
    }

    #[DataProvider('invalidReturnUrls')]
    public function test_rejects_invalid_return_url(string $url): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PaymentRequest(self::eur(100), self::key(), 'pm_123', returnUrl: $url);
    }

    public function test_accepts_valid_metadata(): void
    {
        $request = new PaymentRequest(self::eur(100), self::key(), 'pm_123', metadata: ['order' => '42']);

        self::assertSame(['order' => '42'], $request->metadata);
    }

    /** @return iterable<string, array{array<mixed>}> */
    public static function invalidMetadata(): iterable
    {
        yield 'int value' => [['a' => 1]];
        yield 'int key' => [['x']];
        yield 'numeric string key becomes int' => [['1' => 'x']];
        yield 'null value' => [['a' => null]];
    }

    /**
     * @param array<mixed> $metadata
     */
    #[DataProvider('invalidMetadata')]
    public function test_rejects_invalid_metadata(array $metadata): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PaymentRequest(self::eur(100), self::key(), 'pm_123', metadata: $metadata);
    }

    public function test_accepts_50_metadata_entries(): void
    {
        $request = new PaymentRequest(self::eur(100), self::key(), 'pm_123', metadata: self::metadata(50));

        self::assertCount(50, $request->metadata);
    }

    public function test_rejects_51_metadata_entries(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PaymentRequest(self::eur(100), self::key(), 'pm_123', metadata: self::metadata(51));
    }

    /**
     * @return array<string, string>
     */
    private static function metadata(int $count): array
    {
        $metadata = [];
        for ($i = 1; $i <= $count; $i++) {
            $metadata["key{$i}"] = 'value';
        }

        return $metadata;
    }
}
