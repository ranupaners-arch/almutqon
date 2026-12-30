<?php
declare(strict_types=1);

namespace App\Domain\Identity;

final readonly class GoogleOAuthIdentity
{
    public function __construct(
        public string $subject,
        public string $email,
        public bool $emailVerified,
        public string $name,
    ) {}
}
