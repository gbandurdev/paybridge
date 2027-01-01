<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * No usable response arrived from the provider.
 */
final class NetworkException extends ProviderException implements RetryableException
{
    private function __construct(
        string $message,
        string $provider,
        private readonly bool $ambiguous,
        ?\Throwable $previous,
    ) {
        parent::__construct($message, $provider, previous: $previous);
    }

    /**
     * The request certainly never reached the provider (e.g. DNS failure, connection refused).
     */
    public static function notSent(string $provider, ?\Throwable $previous = null): self
    {
        return new self(
            sprintf('Could not connect to "%s"; the request was not sent.', $provider),
            $provider,
            false,
            $previous,
        );
    }

    /**
     * The request may have reached the provider, but no answer came back (e.g. read timeout).
     */
    public static function outcomeUnknown(string $provider, ?\Throwable $previous = null): self
    {
        return new self(
            sprintf('No response from "%s"; the operation may have been processed.', $provider),
            $provider,
            true,
            $previous,
        );
    }

    public function isAmbiguous(): bool
    {
        return $this->ambiguous;
    }
}
