<?php

declare(strict_types=1);

namespace PayBridge\Money;

use PayBridge\Money\Exception\UnknownCurrency;
use PayBridge\Exception\InvalidRequest;

final readonly class Currency
{
    /** ISO 4217 code => number of decimal places (exponent). */
    private const array KNOWN = [
        'BHD' => 3,
        'EUR' => 2,
        'GBP' => 2,
        'GEL' => 2,
        'JOD' => 3,
        'JPY' => 0,
        'KRW' => 0,
        'KWD' => 3,
        'OMR' => 3,
        'TND' => 3,
        'USD' => 2,
    ];

    private string $code;
    private int $exponent;

    public function __construct(string $code, int $exponent)
    {
        if (preg_match('/^[A-Z]{3}\z/', $code) !== 1) {
            throw new InvalidRequest(sprintf(
                'Currency code must be 3 uppercase letters, got "%s".',
                $code,
            ));
        }

        if ($exponent < 0 || $exponent > 4) {
            throw new InvalidRequest(sprintf(
                'Currency exponent must be between 0 and 4, got %d.',
                $exponent,
            ));
        }

        $this->code = $code;
        $this->exponent = $exponent;
    }

    public static function of(string $code): self
    {
        $normalised = strtoupper($code);

        if (!array_key_exists($normalised, self::KNOWN)) {
            throw UnknownCurrency::forCode($code);
        }

        return new self($normalised, self::KNOWN[$normalised]);
    }

    public function code(): string
    {
        return $this->code;
    }

    public function exponent(): int
    {
        return $this->exponent;
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code
            && $this->exponent === $other->exponent;
    }
}
