<?php
declare(strict_types=1);
namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class ActiveRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = User::query()->find($request->user()?->getAuthIdentifier());
        if (!$user || $user->aktif !== 1 || !in_array($user->peran, ['user', ...User::STAFF_ROLES], true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403);
        }
        if ($roles !== [] && !in_array($user->peran, $roles, true)) {
            abort(403);
        }
        $request->setUserResolver(static fn () => $user);
        return $next($request);
    }
}
