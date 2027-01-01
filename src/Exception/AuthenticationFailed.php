<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * The provider rejected our credentials. A configuration problem, not a customer problem.
 */
final class AuthenticationFailed extends ProviderException
{
    public static function forProvider(string $provider, ?\Throwable $previous = null): self
    {
        return new self(
            sprintf('"%s" rejected the API credentials.', $provider),
            $provider,
            previous: $previous,
        );
    }
}
