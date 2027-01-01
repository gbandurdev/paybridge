<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * The provider answered, but with a server-side failure (HTTP 5xx).
 */
final class ProviderUnavailable extends ProviderException implements RetryableException
{
    private function __construct(
        string $message,
        string $provider,
        private readonly bool $ambiguous,
        ?string $providerCode,
        ?\Throwable $previous,
    ) {
        parent::__construct($message, $provider, $providerCode, $previous);
    }

    /**
     * The provider guarantees that it did not process the request.
     */
    public static function notProcessed(
        string $provider,
        ?string $providerCode = null,
        ?\Throwable $previous = null,
    ): self {
        return new self(
            sprintf('"%s" is unavailable and did not process the request.', $provider),
            $provider,
            false,
            $providerCode,
            $previous,
        );
    }

    /**
     * The provider failed and may have processed the request first (e.g. 500, 502, 504).
     */
    public static function outcomeUnknown(
        string $provider,
        ?string $providerCode = null,
        ?\Throwable $previous = null,
    ): self {
        return new self(
            sprintf('"%s" failed; the operation may have been processed.', $provider),
            $provider,
            true,
            $providerCode,
            $previous,
        );
    }

    public function isAmbiguous(): bool
    {
        return $this->ambiguous;
    }
}
