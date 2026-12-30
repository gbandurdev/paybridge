<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\IdempotencyKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IdempotencyKeyTest extends TestCase
{
    public function test_from_string_keeps_value(): void
    {
        $key = IdempotencyKey::fromString('order-42');

        self::assertSame('order-42', $key->value());
    }

    public function test_accepts_exactly_255_characters(): void
    {
        $value = str_repeat('a', 255);

        self::assertSame($value, IdempotencyKey::fromString($value)->value());
    }

    public function test_accepts_full_printable_range(): void
    {
        self::assertSame('!', IdempotencyKey::fromString('!')->value());
        self::assertSame('~', IdempotencyKey::fromString('~')->value());
    }

    /** @return iterable<string, array{string}> */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => [''];
        yield '256 characters' => [str_repeat('a', 256)];
        yield 'contains space' => ['a b'];
        yield 'trailing newline' => ["key\n"];
        yield 'contains tab' => ["tab\t"];
        yield 'non-ascii' => ['ключ'];
    }

    #[DataProvider('invalidKeys')]
    public function test_rejects_invalid_keys(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        IdempotencyKey::fromString($value);
    }

    public function test_generate_returns_valid_key(): void
    {
        $generated = IdempotencyKey::generate();

        self::assertSame(32, strlen($generated->value()));
        self::assertTrue(IdempotencyKey::fromString($generated->value())->equals($generated));
    }

    public function test_generate_returns_unique_keys(): void
    {
        $seen = [];
        for ($i = 0; $i < 1000; $i++) {
            $seen[IdempotencyKey::generate()->value()] = true;
        }

        self::assertCount(1000, $seen);
    }

    public function test_equals_compares_by_value(): void
    {
        $a = IdempotencyKey::fromString('order-42');
        $b = IdempotencyKey::fromString('order-42');
        $c = IdempotencyKey::fromString('order-43');

        self::assertNotSame($a, $b);
        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }
}
