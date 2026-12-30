<?php
declare(strict_types=1);

namespace App\Domain\Identity;

use Illuminate\Http\RedirectResponse;

interface GoogleOAuthProvider
{
    public function redirect(): RedirectResponse;

    public function user(): GoogleOAuthIdentity;
}
