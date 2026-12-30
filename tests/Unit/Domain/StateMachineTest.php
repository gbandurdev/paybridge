<?php

declare(strict_types=1);

namespace PayBridge\Tests\Unit\Domain;

use PayBridge\Domain\Exception\InvalidTransition;
use PayBridge\Domain\PaymentStatus;
use PayBridge\Domain\StateMachine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StateMachineTest extends TestCase
{
    /**
     * An independent copy of the rules. If StateMachine changes by mistake, this disagrees.
     */
    private const array ALLOWED = [
        ['Pending', 'RequiresAction'],
        ['Pending', 'Authorized'],
        ['Pending', 'Captured'],
        ['Pending', 'Failed'],
        ['Pending', 'Canceled'],
        ['RequiresAction', 'Authorized'],
        ['RequiresAction', 'Captured'],
        ['RequiresAction', 'Failed'],
        ['RequiresAction', 'Canceled'],
        ['Authorized', 'Captured'],
        ['Authorized', 'Canceled'],
        ['Captured', 'PartiallyRefunded'],
        ['Captured', 'Refunded'],
        ['PartiallyRefunded', 'PartiallyRefunded'],
        ['PartiallyRefunded', 'Refunded'],
    ];

    /** @return iterable<string, array{PaymentStatus, PaymentStatus, bool}> */
    public static function everyPair(): iterable
    {
        foreach (PaymentStatus::cases() as $from) {
            foreach (PaymentStatus::cases() as $to) {
                $allowed = in_array([$from->name, $to->name], self::ALLOWED, true);
                yield "{$from->name} -> {$to->name}" => [$from, $to, $allowed];
            }
        }
    }

    #[DataProvider('everyPair')]
    public function test_transition_table(PaymentStatus $from, PaymentStatus $to, bool $allowed): void
    {
        self::assertSame($allowed, new StateMachine()->canTransition($from, $to));
    }

    /** @return iterable<string, array{PaymentStatus}> */
    public static function terminalStatuses(): iterable
    {
        foreach (PaymentStatus::cases() as $status) {
            if ($status->isTerminal()) {
                yield $status->name => [$status];
            }
        }
    }

    #[DataProvider('terminalStatuses')]
    public function test_terminal_states_allow_nothing(PaymentStatus $status): void
    {
        self::assertSame([], (new StateMachine())->allowedFrom($status));
    }

    public function test_same_state_is_not_a_transition_except_partially_refunded(): void
    {
        $machine = new StateMachine();

        foreach (PaymentStatus::cases() as $status) {
            self::assertSame(
                $status === PaymentStatus::PartiallyRefunded,
                $machine->canTransition($status, $status),
                $status->name,
            );
        }
    }

    public function test_allowed_from_agrees_with_can_transition(): void
    {
        $machine = new StateMachine();

        foreach (PaymentStatus::cases() as $from) {
            foreach (PaymentStatus::cases() as $to) {
                self::assertSame(
                    in_array($to, $machine->allowedFrom($from), true),
                    $machine->canTransition($from, $to),
                    "{$from->name} -> {$to->name}",
                );
            }
        }
    }

    public function test_assert_transition_passes_for_allowed_move(): void
    {
        new StateMachine()->assertTransition(PaymentStatus::Pending, PaymentStatus::Captured);

        $this->addToAssertionCount(1);
    }

    public function test_assert_transition_throws_for_forbidden_move(): void
    {
        $this->expectException(InvalidTransition::class);
        $this->expectExceptionMessage('from Refunded to Captured');

        new StateMachine()->assertTransition(PaymentStatus::Refunded, PaymentStatus::Captured);
    }
}
