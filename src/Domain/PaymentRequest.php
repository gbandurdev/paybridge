<?php

declare(strict_types=1);

namespace PayBridge\Domain;

use PayBridge\Money\Money;
use PayBridge\Exception\InvalidRequest;

/**
 * "Please charge this customer." A command, validated on creation.
 */
final readonly class PaymentRequest
{
    private const int MAX_METADATA_ENTRIES = 50;

    /** @var array<string, string> */
    public array $metadata;

    /**
     * @param array<mixed> $metadata
     */
    public function __construct(
        public Money $amount,
        public IdempotencyKey $idempotencyKey,
        public string $paymentMethod,
        public bool $capture = true,
        public ?string $description = null,
        public ?string $returnUrl = null,
        array $metadata = [],
    ) {
        Guard::positive($amount, 'Payment amount');
        Guard::notBlank($paymentMethod, 'Payment method');

        if ($returnUrl !== null) {
            self::assertValidReturnUrl($returnUrl);
        }

        $this->metadata = self::validMetadata($metadata);
    }

    private static function assertValidReturnUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = is_array($parts) ? strtolower($parts['scheme'] ?? '') : '';
        $host = is_array($parts) ? strtolower($parts['host'] ?? '') : '';

        $isHttps = $scheme === 'https';
        $isLocalHttp = $scheme === 'http' && in_array($host, ['localhost', '127.0.0.1'], true);

        if ($host === '' || (!$isHttps && !$isLocalHttp)) {
            throw new InvalidRequest(sprintf(
                'Return URL must be an absolute https:// URL, got "%s".',
                $url,
            ));
        }
    }

    /**
     * @param array<mixed> $metadata
     *
     * @return array<string, string>
     */
    private static function validMetadata(array $metadata): array
    {
        if (count($metadata) > self::MAX_METADATA_ENTRIES) {
            throw new InvalidRequest(sprintf(
                'Metadata may contain at most %d entries.',
                self::MAX_METADATA_ENTRIES,
            ));
        }

        $clean = [];
        foreach ($metadata as $key => $value) {
            if (!is_string($key) || !is_string($value)) {
                throw new InvalidRequest('Metadata keys and values must be strings.');
            }
            $clean[$key] = $value;
        }

        return $clean;
    }
}
