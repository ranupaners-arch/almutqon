<?php
declare(strict_types=1);

namespace App\Notifications;

final class WhatsAppDeliveryResult
{
    private function __construct(
        public readonly string $state,
        public readonly string $code = '',
        public readonly bool $retryable = false,
    ) {}

    public static function accepted(): self { return new self('accepted'); }

    public static function rejected(string $code, bool $retryable): self
    {
        return new self('rejected', self::safeCode($code), $retryable);
    }

    public static function unknown(string $code = 'ambiguous'): self
    {
        return new self('unknown', self::safeCode($code));
    }

    private static function safeCode(string $code): string
    {
        return preg_match('/\A[a-z_]{1,40}\z/i', $code) === 1 ? $code : 'transport_error';
    }
}
