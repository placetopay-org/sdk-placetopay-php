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

    /**
     * Masks the sensitive instrument data (card number, cvv, pin, otp and password) wherever it appears.
     */
    public function cleanUp(mixed $context): array
    {
        if (!is_array($context)) {
            return [];
        }

        foreach ($context as $key => $value) {
            if (is_array($value)) {
                $context[$key] = $key === 'instrument' ? $this->maskInstrument($value) : $this->cleanUp($value);
            }
        }

        return $context;
    }

    private function maskInstrument(array $instrument): array
    {
        if (isset($instrument['card']['number'])) {
            $instrument['card']['number'] = '****' . substr((string)$instrument['card']['number'], -4);
        }

        foreach ([['card', 'cvv'], ['token', 'cvv'], ['pin'], ['otp'], ['password']] as $path) {
            $target = &$instrument;
            foreach ($path as $segment) {
                if (!is_array($target) || !array_key_exists($segment, $target)) {
                    unset($target);
                    continue 2;
                }
                $target = &$target[$segment];
            }
            $target = '***';
            unset($target);
        }

        return $instrument;
    }
}
