<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Money;

use PayBridge\Money\Currency;
use PayBridge\Money\Exception\AmountOverflow;
use PayBridge\Money\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PayBridge\Money\Exception\InvalidAmount;
use PayBridge\Money\Exception\CurrencyMismatch;
use Random\RandomException;

final class MoneyTest extends TestCase
{
    /** @return array<string, array{string, string, int}> */
    public static function decimalAmounts(): array
    {
        return [
            'EUR with cents'     => ['10.50', 'EUR', 1050],
            'JPY no minor unit'  => ['1000',  'JPY', 1000],
            'KWD three decimals' => ['1.234', 'KWD', 1234],
            'EUR whole number'   => ['10',    'EUR', 1000],
            'EUR one decimal'    => ['0.5',   'EUR', 50],
        ];
    }


    #[DataProvider('decimalAmounts')]
    public function test_from_decimal_converts_using_currency_exponent(
        string $input,
        string $currencyCode,
        int $expectedMinor,
    ): void {
        $money = Money::fromDecimal($input, Currency::of($currencyCode));

        $this->assertSame($expectedMinor, $money->amount());
    }

    public function test_from_decimal_accepts_negative(): void
    {
        $money = Money::fromDecimal('-10.50', Currency::of('EUR'));

        $this->assertSame(-1050, $money->amount());
    }

    /** @return array<string, array{string}> */
    public static function malformedAmounts(): array
    {
        return [
            // empty / whitespace
            'empty'              => [''],
            'only space'         => [' '],
            'leading space'      => [' 10'],
            'trailing space'     => ['10 '],
            'trailing newline'   => ["10\n"],
            'tab'                => ["10\t"],

            // sign
            'plus sign'          => ['+10'],
            'double minus'       => ['--10'],
            'minus at end'       => ['10-'],
            'space after minus'  => ['- 10'],
            'only minus'         => ['-'],

            // decimal point
            'no whole part'      => ['.50'],
            'no fraction'        => ['10.'],
            'double dot'         => ['10..5'],
            'two dots'           => ['10.5.0'],
            'only dot'           => ['.'],

            // separators people really type
            'comma decimal'      => ['10,50'],
            'thousands comma'    => ['1,000.00'],
            'thousands space'    => ['1 000'],
            'underscore'         => ['1_000'],

            // not digits
            'letters'            => ['abc'],
            'digit then letter'  => ['10a'],
            'scientific'         => ['1e3'],
            'hex'                => ['0x1A'],
            'INF'                => ['INF'],
            'NaN'                => ['NaN'],

            // symbols and units
            'euro symbol'        => ['€10'],
            'dollar symbol'      => ['$10.50'],
            'with code'          => ['10 EUR'],

            // non-ASCII digits
            'arabic digits'      => ['١٠'],
            'full-width digits'  => ['１０'],
        ];
    }

    #[DataProvider('malformedAmounts')]
    public function test_from_decimal_rejects_malformed_strings(
        string $input,
    ): void {
        $this->expectException(InvalidAmount::class);

        Money::fromDecimal($input, Currency::of('EUR'));
    }

    /** @return array<string, array{string, string}> */
    public static function tooManyDecimals(): array
    {
        return [
            'EUR three decimals' => ['10.511',   'EUR'],
            'JPY any decimals'   => ['1000.11',  'JPY'],
            'KWD six decimals'   => ['1.234123', 'KWD'],
        ];
    }

    #[DataProvider('tooManyDecimals')]
    public function test_from_decimal_rejects_too_many_decimals(
        string $amount,
        string $currency,
    ): void {
        $this->expectException(InvalidAmount::class);

        Money::fromDecimal($amount, Currency::of($currency));
    }

    /** @return array<string, array{string, string}> */
    public static function overflowDecimals(): array
    {
        return [
            'JPY far too big'       => ['99999999999999999999',  'JPY'],
            'JPY one past max'      => ['9223372036854775808',   'JPY'],
            'JPY negative past max' => ['-9223372036854775808',  'JPY'],
            'EUR one past max'      => ['92233720368547758.08',  'EUR'],
            'EUR overflow via padding' => ['92233720368547759',  'EUR'],
        ];
    }

    #[DataProvider('overflowDecimals')]
    public function test_from_decimal_throws_on_overflow(
        string $amount,
        string $currency,
    ): void {
        $this->expectException(AmountOverflow::class);

        Money::fromDecimal($amount, Currency::of($currency));
    }

    /** @return array<string, array{int, string, string}> */
    public static function minorToDecimal(): array
    {
        return [
            // the edge cases
            'EUR five cents'          => [5,    'EUR', '0.05'],
            'EUR minus five cents'    => [-5,   'EUR', '-0.05'],
            'EUR zero'                => [0,    'EUR', '0.00'],

            // normal values
            'EUR with cents'          => [1050, 'EUR', '10.50'],
            'EUR negative'            => [-1050,'EUR', '-10.50'],
            'EUR exactly one'         => [100,  'EUR', '1.00'],
            'EUR fifty cents'         => [50,   'EUR', '0.50'],

            // other exponents
            'JPY no decimals'         => [1000, 'JPY', '1000'],
            'JPY negative'            => [-1000,'JPY', '-1000'],
            'JPY zero'                => [0,    'JPY', '0'],
            'KWD three decimals'      => [1234, 'KWD', '1.234'],
            'KWD one fils'            => [5,    'KWD', '0.005'],

            // limits
            'EUR max'                 => [PHP_INT_MAX,  'EUR', '92233720368547758.07'],
            'EUR negative max'        => [-PHP_INT_MAX, 'EUR', '-92233720368547758.07'],
        ];
    }


    #[DataProvider('minorToDecimal')]
    public function test_to_decimal_formats_with_exponent(
        int $minor,
        string $code,
        string $expected,
    ): void {
        $money = Money::ofMinor($minor, Currency::of($code));

        $this->assertSame($expected, $money->toDecimal());
    }

    /** @return array<string, array{string, string}> */
    public static function canonicalDecimals(): array
    {
        return [
            'EUR with cents'     => ['10.50',  'EUR'],
            'EUR five cents'     => ['0.05',   'EUR'],
            'EUR zero'           => ['0.00',   'EUR'],
            'EUR negative'       => ['-10.50', 'EUR'],
            'EUR minus 5 cents'  => ['-0.05',  'EUR'],
            'JPY whole'          => ['1000',   'JPY'],
            'JPY zero'           => ['0',      'JPY'],
            'JPY negative'       => ['-1000',  'JPY'],
            'KWD three decimals' => ['1.234',  'KWD'],
            'KWD one fils'       => ['0.005',  'KWD'],
            'EUR max'            => ['92233720368547758.07',  'EUR'],
            'EUR negative max'   => ['-92233720368547758.07', 'EUR'],
        ];
    }

    #[DataProvider('canonicalDecimals')]
    public function test_from_decimal_and_to_decimal_round_trip(string $decimal, string $code): void
    {
        $money = Money::fromDecimal($decimal, Currency::of($code));

        $this->assertSame($decimal, $money->toDecimal());
    }


    public function test_of_minor_rejects_php_int_min(): void
    {
        $this->expectException(AmountOverflow::class);

        Money::ofMinor(PHP_INT_MIN, Currency::of('EUR'));
    }

    public function test_arithmetic_with_different_currency_throws(): void
    {
        $this->expectException(CurrencyMismatch::class);

        $euro = Money::ofMinor(1040, Currency::of('EUR'));
        $usd = Money::ofMinor(1050, Currency::of('USD'));

        $euro->add($usd);
    }

    public function test_add_throws_on_integer_overflow(): void
    {
        $maxEuro = Money::ofMinor(PHP_INT_MAX, Currency::of('EUR'));
        $oneEuro = Money::ofMinor(1, Currency::of('EUR'));

        $this->expectException(AmountOverflow::class);

        $maxEuro->add($oneEuro);
    }

    public function test_subtract_throws_on_underflow(): void
    {
        $eur = Currency::of('EUR');
        $min = Money::ofMinor(-PHP_INT_MAX, $eur);
        $one = Money::ofMinor(1, $eur);

        $this->expectException(AmountOverflow::class);

        $min->subtract($one);
    }

    public function test_add_at_exact_limit_succeeds(): void
    {
        $eur = Currency::of('EUR');
        $almostMax = Money::ofMinor(PHP_INT_MAX - 1, $eur);
        $one = Money::ofMinor(1, $eur);
        $result = $almostMax->add($one);


        $this->assertSame(PHP_INT_MAX, $result->amount());
    }

    /** @return array<string, array{int, int}> */
    public static function negations(): array
    {
        return [
            'positive to negative' => [5, -5],
            'negative to positive' => [-5, 5],
            'zero stays zero'      => [0, 0],
            'max to negative max'  => [PHP_INT_MAX, -PHP_INT_MAX],
            'negative max to max'  => [-PHP_INT_MAX, PHP_INT_MAX],
        ];
    }

    #[DataProvider('negations')]
    public function test_negate_flips_sign(int $amount, int $expected): void
    {
        $money = Money::ofMinor($amount, Currency::of('EUR'));

        $this->assertSame($expected, $money->negate()->amount());
    }

    public function test_add_and_subtract_return_new_instance_and_leave_original_unchanged(): void
    {
        $eur = Currency::of('EUR');
        $a = Money::ofMinor(15, $eur);
        $b = Money::ofMinor(10, $eur);

        $sum = $a->add($b);
        $difference = $a->subtract($b);

        // results are correct
        $this->assertSame(25, $sum->amount());
        $this->assertSame(5, $difference->amount());

        // originals unchanged
        $this->assertSame(15, $a->amount());
        $this->assertSame(10, $b->amount());

        // new objects were returned
        $this->assertNotSame($a, $sum);
        $this->assertNotSame($a, $difference);
    }


    /**
     * @param list<Money> $parts
     * @return list<int>
     */
    private static function amounts(array $parts): array
    {
        return array_map(static fn(Money $m): int => $m->amount(), $parts);
    }

    /** @return array<string, array{int, list<int>, list<int>}> */
    public static function allocations(): array
    {
        return [
            'three equal parts'   => [1000, [1, 1, 1], [334, 333, 333]],
            'two equal, odd cent' => [5,    [1, 1],    [3, 2]],
            'exact 70/30'         => [100,  [70, 30],  [70, 30]],
            'zero ratio skipped'  => [5,    [1, 0, 1], [3, 0, 2]],
            'negative amount'     => [-1000,[1, 1, 1], [-334, -333, -333]],
            'zero amount'         => [0,    [1, 1],    [0, 0]],
        ];
    }

    /**
     * @param list<int> $ratios
     * @param list<int> $expected
     */
    #[DataProvider('allocations')]
    public function test_allocate_distributes_remainder_without_losing_cents(
        int $amount,
        array $ratios,
        array $expected,
    ): void {
        $money = Money::ofMinor($amount, Currency::of('EUR'));

        $parts = $money->allocate(...$ratios);

        $this->assertSame($expected, self::amounts($parts));
        $this->assertSame($amount, array_sum(self::amounts($parts)));
    }

    /**
     * @throws RandomException
     */
    public function test_allocate_never_loses_a_cent(): void
    {
        $eur = Currency::of('EUR');

        for ($i = 0; $i < 500; $i++) {
            $amount = random_int(-1_000_000_000, 1_000_000_000);

            $ratios = [random_int(1, 100)];          // at least one ratio ≥ 1
            $extra = random_int(0, 5);
            for ($j = 0; $j < $extra; $j++) {
                $ratios[] = random_int(0, 100);      // zeros allowed here
            }
            shuffle($ratios);                        // the ≥1 ratio isn't always first

            $parts = Money::ofMinor($amount, $eur)->allocate(...$ratios);

            $context = sprintf('amount=%d ratios=[%s]', $amount, implode(', ', $ratios));

            $this->assertCount(count($ratios), $parts, $context);
            $this->assertSame($amount, array_sum(self::amounts($parts)), $context);
        }
    }

    /** @return array<string, array{list<int>}> */
    public static function invalidRatios(): array
    {
        return [
            'no ratios'      => [[]],
            'all zero'       => [[0, 0]],
            'negative ratio' => [[1, -1]],
        ];
    }

    /** @param list<int> $ratios */
    #[DataProvider('invalidRatios')]
    public function test_allocate_rejects_invalid_ratios(array $ratios): void
    {
        $money = Money::ofMinor(1000, Currency::of('EUR'));

        $this->expectException(\InvalidArgumentException::class);

        $money->allocate(...$ratios);
    }

    public function test_equals_compares_amount_and_currency(): void
    {
        $oneEuroA  = Money::ofMinor(100, Currency::of('EUR'));
        $oneEuroB  = Money::ofMinor(100, Currency::of('EUR'));
        $twoEuro   = Money::ofMinor(200, Currency::of('EUR'));
        $oneDollar = Money::ofMinor(100, Currency::of('USD'));

        // same amount, same currency → true
        $this->assertTrue($oneEuroA->equals($oneEuroB));

        // different amount → false
        $this->assertFalse($oneEuroA->equals($twoEuro));

        // different currency → false, and no exception
        $this->assertFalse($oneEuroA->equals($oneDollar));
    }

    public function test_compare_throws_on_currency_mismatch(): void
    {
        $this->expectException(CurrencyMismatch::class);

        Money::ofMinor(100, Currency::of('EUR'))
            ->compare(Money::ofMinor(100, Currency::of('USD')));
    }

    public function test_compare_returns_minus_one_zero_one(): void
    {
        $eur  = Currency::of('EUR');
        $five = Money::ofMinor(500, $eur);
        $ten  = Money::ofMinor(1000, $eur);
        $tenB = Money::ofMinor(1000, $eur);

        $this->assertSame(-1, $five->compare($ten));
        $this->assertSame(0, $ten->compare($tenB));
        $this->assertSame(1, $ten->compare($five));
    }

    public function test_greater_than_and_less_than(): void
    {
        $eur  = Currency::of('EUR');
        $five = Money::ofMinor(500, $eur);
        $ten  = Money::ofMinor(1000, $eur);
        $tenB = Money::ofMinor(1000, $eur);

        $this->assertTrue($ten->greaterThan($five));
        $this->assertFalse($five->greaterThan($ten));

        $this->assertTrue($five->lessThan($ten));
        $this->assertFalse($ten->lessThan($five));

        // equal: neither greater nor less
        $this->assertFalse($ten->greaterThan($tenB));
        $this->assertFalse($ten->lessThan($tenB));
    }

    public function test_comparison_with_different_currency_throws(): void
    {
        $this->expectException(CurrencyMismatch::class);

        Money::ofMinor(100, Currency::of('EUR'))
            ->greaterThan(Money::ofMinor(100, Currency::of('USD')));

    }

    /** @return array<string, array{int, bool, bool, bool}> */
    public static function signs(): array
    {
        return [
            'zero'     => [0,  true,  false, false],
            'positive' => [5,  false, true,  false],
            'negative' => [-5, false, false, true],
        ];
    }

    #[DataProvider('signs')]
    public function test_sign_checks(
        int $amount,
        bool $isZero,
        bool $isPositive,
        bool $isNegative,
    ): void {
        $money = Money::ofMinor($amount, Currency::of('EUR'));

        $this->assertSame($isZero, $money->isZero());
        $this->assertSame($isPositive, $money->isPositive());
        $this->assertSame($isNegative, $money->isNegative());
    }

}
