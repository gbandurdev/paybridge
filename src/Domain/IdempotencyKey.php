<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use Random\RandomException;
use PayBridge\Exception\InvalidRequest;

/**
 * A client-chosen key that makes a money-moving request safe to repeat.
 * Same key = same operation; the provider (and later our own store) will not do it twice.
 */
final readonly class IdempotencyKey
{
    private const int MAX_LENGTH = 255;

    private function __construct(
        private string $value,
    ) {}

    public static function fromString(string $key): self
    {
        // 1 to 255 printable ASCII characters (0x21 '!' to 0x7E '~'): no spaces, no control chars.
        if (preg_match('/^[\x21-\x7E]{1,' . self::MAX_LENGTH . '}\z/', $key) !== 1) {
            throw new InvalidRequest(sprintf(
                'Idempotency key must be 1-%d printable ASCII characters without spaces (got %d bytes).',
                self::MAX_LENGTH,
                strlen($key),
            ));
        }

        return new self($key);
    }

    /**
     * @throws RandomException
     */
    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(16)));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
