<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\GoogleAccountResolver;
use App\Domain\Identity\GoogleOAuthProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

final class GoogleOAuthController
{
    public function redirect(GoogleOAuthProvider $provider): RedirectResponse
    {
        abort_unless(config('integrations.google_oauth.enabled'), 404);

        try {
            return $provider->redirect();
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('login')->withErrors(['identity' => 'Login Google belum dapat dimulai.']);
        }
    }

    public function callback(
        Request $request,
        GoogleOAuthProvider $provider,
        GoogleAccountResolver $accounts,
    ): RedirectResponse {
        abort_unless(config('integrations.google_oauth.enabled'), 404);

        try {
            $user = $accounts->resolve($provider->user());
        } catch (ValidationException) {
            return redirect()->route('login')->withErrors(['identity' => 'Akun Google tidak dapat digunakan.']);
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('login')->withErrors(['identity' => 'Login Google gagal. Silakan coba lagi.']);
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()->route('portal');
    }
}
