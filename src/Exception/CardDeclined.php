<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * The payment was refused. A final answer: do not retry with the same card.
 */
final class CardDeclined extends ProviderException
{
    private function __construct(
        string $message,
        string $provider,
        public readonly DeclineReason $reason,
        ?string $providerCode,
        ?\Throwable $previous,
    ) {
        parent::__construct($message, $provider, $providerCode, $previous);
    }

    public static function because(
        string $provider,
        DeclineReason $reason,
        ?string $providerCode = null,
        ?\Throwable $previous = null,
    ): self {
        return new self(
            sprintf('Card declined by "%s": %s.', $provider, $reason->value),
            $provider,
            $reason,
            $providerCode,
            $previous,
        );
    }
}
