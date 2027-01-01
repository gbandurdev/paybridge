<?php

declare(strict_types=1);

namespace PayBridge\Exception;

/**
 * The provider refused the request because we sent too many (HTTP 429).
 */
final class RateLimitedException extends ProviderException implements RetryableException
{
    private function __construct(
        string $message,
        string $provider,
        public readonly ?int $retryAfterSeconds,
        ?\Throwable $previous,
    ) {
        parent::__construct($message, $provider, previous: $previous);
    }

    /**
     * @param int|null $seconds how long to wait; null when the provider did not say
     */
    public static function retryAfter(string $provider, ?int $seconds, ?\Throwable $previous = null): self
    {
        if ($seconds !== null && $seconds < 0) {
            throw new InvalidRequest(sprintf('Retry-After must not be negative, got %d.', $seconds));
        }

        $message = $seconds === null
            ? sprintf('"%s" rate limit reached.', $provider)
            : sprintf('"%s" rate limit reached; retry after %d seconds.', $provider, $seconds);

        return new self($message, $provider, $seconds, $previous);
    }

    public function isAmbiguous(): bool
    {
        return false;
    }
}
