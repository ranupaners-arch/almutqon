<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\IdentityService;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class RegisterController
{
    public function __invoke(Request $request, IdentityService $identity): RedirectResponse
    {
        $input = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:filter', 'max:150'],
            'password' => ['required', 'string', 'min:6', 'max:72'],
        ]);
        if (strlen($input['password']) > 72 || str_contains($input['password'], "\0")) {
            return back()->withErrors(['password' => 'Password tidak valid atau melebihi 72 byte.'])
                ->onlyInput('name', 'email');
        }

        $email = $input['email'];
        $unavailable = fn () => back()->withErrors([
            'email' => 'Email tidak tersedia. Silakan masuk atau hubungi pengelola.',
        ])->onlyInput('name', 'email');

        // Unlinked legacy records are visible by email. Require assisted verification first.
        if (User::where('email', $email)->exists() ||
            DB::table('pendaftar')->whereNull('user_id')->where('user_email', $email)->exists()) {
            return $unavailable();
        }

        $hash = password_hash($input['password'], PASSWORD_BCRYPT);
        try {
            $user = DB::transaction(function () use ($identity, $input, $email, $hash): User {
                $id = DB::table('users')->insertGetId([
                    'member_id' => $identity->allocateMemberId(),
                    'name' => $input['name'],
                    'email' => $email,
                    'password' => $hash,
                    'peran' => 'user',
                ]);

                return User::findOrFail($id);
            });
        } catch (UniqueConstraintViolationException) {
            return $unavailable();
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()->route('portal');
    }
}
