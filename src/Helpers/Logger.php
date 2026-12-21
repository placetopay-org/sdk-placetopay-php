<?php

namespace PlacetoPay\PlacetoPaySdk\Helpers;

use Psr\Log\LoggerInterface;
use Stringable;

/**
 * @method void emergency(string $message, array $context = [])
 * @method void alert(string $message, array $context = [])
 * @method void critical(string $message, array $context = [])
 * @method void error(string $message, array $context = [])
 * @method void warning(string $message, array $context = [])
 * @method void notice(string $message, array $context = [])
 * @method void info(string $message, array $context = [])
 * @method void debug(string $message, array $context = [])
 */
class Logger
{
    // Values that are never logged
    private const HIDDEN = ['cvv', 'pin', 'otp', 'password'];

    // Values that are logged with only the last 4 characters
    private const PARTIAL = ['token', 'subtoken'];

    // Values of the card that are never logged, besides the HIDDEN ones
    private const HIDDEN_CARD = ['expiration', 'expirationMonth', 'expirationYear'];

    public function __construct(protected readonly ?LoggerInterface $logger = null)
    {
    }

    public function log(string $level, string|Stringable $message, array $context = []): void
    {
        $this->logger?->log($level, '(REDIRECTION_LOG) ' . $message, $this->cleanUp($context));
    }

    public function __call(string $name, array $arguments): void
    {
        $this->log($name, $arguments[0], $arguments[1] ?? []);
    }

    public function cleanUp(mixed $context): array
    {
        if (!is_array($context)) {
            return [];
        }

        return $this->mask($context);
    }

    private function mask(array $data, ?string $parent = null): array
    {
        // Checkout returns the token of a subscription as a list of keyword and value
        if (isset($data['keyword'], $data['value']) && is_string($data['keyword'])) {
            $data['value'] = $this->maskValue($data['keyword'], $data['value'], null);
        }

        foreach ($data as $key => $value) {
            $key = (string)$key;

            if ($key === 'auth' && is_array($value)) {
                // Only the login is useful to trace the requests, the digest, nonce and seed are not logged
                $data[$key] = array_intersect_key($value, ['login' => true]);
            } elseif ($key === 'result' && $parent === null && is_string($value) && is_array($decoded = json_decode($value, true))) {
                // Raw body of the response
                $data[$key] = $this->mask($decoded);
            } elseif (is_array($value)) {
                $data[$key] = $this->mask($value, $key);
            } else {
                $data[$key] = $this->maskValue($key, $value, $parent);
            }
        }

        return $data;
    }

    private function maskValue(string $key, mixed $value, ?string $parent): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (in_array($key, self::HIDDEN, true) || ($parent === 'card' && in_array($key, self::HIDDEN_CARD, true))) {
            return '***';
        }

        if (in_array($key, self::PARTIAL, true) || ($parent === 'card' && $key === 'number')) {
            return '****' . substr((string)$value, -4);
        }

        return $value;
    }
}
