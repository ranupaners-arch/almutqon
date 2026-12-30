<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

final class LoginController
{
    public function store(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'identity' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        $identity = trim($input['identity']);
        $key = 'login:'.hash('sha256', mb_strtolower($identity));
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['identity' => 'Terlalu banyak percobaan. Coba lagi nanti.']);
        }
        $matches = User::query()->where('email', $identity)
            ->orWhere('staff_id', $identity)
            ->orWhere('id_pengajar', $identity)
            ->limit(2)->get();
        $user = $matches->count() === 1 ? $matches->first() : null;
        // Preserve existing hashes, including staff hashes synchronized to Verif.
        // No automatic rehash and no remember-token write in the pilot.
        $hash = $user?->password;
        $valid = password_verify($input['password'], is_string($hash) && $hash !== ''
            ? $hash : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
        if (!$user || !$hash || !$valid || $user->aktif !== 1
            || !in_array($user->peran, ['user', ...User::STAFF_ROLES], true)) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['identity' => 'Identitas atau password tidak valid.'])->onlyInput('identity');
        }
        RateLimiter::clear($key);
        Auth::login($user, false);
        $request->session()->regenerate();
        return redirect()->route('portal');
    }
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
