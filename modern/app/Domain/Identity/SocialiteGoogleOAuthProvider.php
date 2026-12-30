<?php
declare(strict_types=1);

namespace App\Domain\Identity;

use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;

final class SocialiteGoogleOAuthProvider implements GoogleOAuthProvider
{
    public function redirect(): RedirectResponse
    {
        // Keep Socialite's web-session state check enabled; do not use stateless().
        return Socialite::driver('google')->redirect();
    }

    public function user(): GoogleOAuthIdentity
    {
        $user = Socialite::driver('google')->user();
        $raw = $user->getRaw();

        return new GoogleOAuthIdentity(
            (string) $user->getId(),
            strtolower(trim((string) $user->getEmail())),
            ($raw['email_verified'] ?? false) === true,
            trim((string) ($user->getName() ?? '')),
        );
    }
}
