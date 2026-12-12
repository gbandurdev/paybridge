<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Money;

use PHPUnit\Framework\TestCase;
use PayBridge\Money\Currency;
use PayBridge\Money\Exception\UnknownCurrency;
use PHPUnit\Framework\Attributes\DataProvider;

final class CurrencyTest extends TestCase
{
    /** @return array<string, array{string, int}> */
    public static function knownCurrencies(): array
    {
        return [
            'US dollar'     => ['USD', 2],
            'Euro'          => ['EUR', 2],
            'Japanese yen'  => ['JPY', 0],
            'Kuwaiti dinar' => ['KWD', 3],
            'Georgian lari' => ['GEL', 2],
        ];
    }

    #[DataProvider('knownCurrencies')]
    public function test_of_returns_known_currency_with_correct_exponent(
        string $code,
        int $exponent,
    ): void {
        $currency = Currency::of($code);

        $this->assertSame($code, $currency->code());
        $this->assertSame($exponent, $currency->exponent());
    }

    /** @return array<string, array{string, string}> */
    public static function lowercaseCodes(): array
    {
        return [
            'lowercase' => ['usd', 'USD'],
            'mixed case' => ['eUr', 'EUR'],
            'yen'        => ['jpy', 'JPY'],
        ];
    }

    #[DataProvider('lowercaseCodes')]
    public function test_of_normalises_lowercase_code(string $input, string $expected): void
    {
        $currency = Currency::of($input);

        $this->assertSame($expected, $currency->code());
    }

    /** @return array<string, array{string}> */
    public static function invalidCodes(): array
    {
        return [
            'unknown'    => ['ZZZ'],
            'empty'      => [''],
            'too short'  => ['US'],
            'too long'   => ['USDD'],
        ];
    }

    #[DataProvider('invalidCodes')]
    public function test_of_throws_for_unknown_code(string $code): void
    {
        $this->expectException(UnknownCurrency::class);

        Currency::of($code);
    }

    /** @return array<string, array{string}> */
    public static function malformedCodes(): array
    {
        return [
            'too short'        => ['EU'],
            'too long'         => ['EURO'],
            'contains digit'   => ['E1R'],
            'empty'            => [''],
            'lowercase'        => ['eur'],
            'trailing newline' => ["EUR\n"],
        ];
    }

    #[DataProvider('malformedCodes')]
    public function test_constructor_rejects_invalid_code(string $code): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Currency($code, 2);
    }

    /** @return array<string, array{string, int}> */
    public static function outOfRangeExponents(): array
    {
        return [
            'US dollar'     => ['USD', -1],
            'Euro'          => ['EUR', 5],
        ];
    }

    #[DataProvider('outOfRangeExponents')]
    public function test_constructor_rejects_exponent_out_of_range(string $code, int $exponent): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Currency($code, $exponent);
    }


    public function test_equals_compares_by_value(): void
    {
        $a = Currency::of('EUR');
        $b = Currency::of('EUR');
        $usd = Currency::of('USD');

        $this->assertNotSame($a, $b);
        $this->assertTrue($a->equals($b));
        $this->assertFalse($a->equals($usd));
    }
}
