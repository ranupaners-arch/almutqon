<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\ParticipantReset;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final class RecoveryController
{
    public function requestLink(Request $request): RedirectResponse
    {
        abort_unless(config('recovery.enabled'), 404);
        $email = $request->validate(['email' => ['required','string','email:filter','max:150']])['email'];
        $token = DB::transaction(function () use ($email): ?string {
            $account = User::where('email', $email)->where('peran', 'user')->where('aktif', 1)
                ->lockForUpdate()->first();
            if (!$account) {
                return null;
            }
            $token = bin2hex(random_bytes(32));
            DB::table('password_resets')->where('email', $email)->delete();
            DB::table('password_resets')->insert([
                'email' => $email,
                'token' => $token,
                'expires_at' => DB::raw("NOW() + INTERVAL '30 minutes'"),
            ]);

            return $token;
        });

        if ($token !== null) {
            $url = rtrim(config('app.url'), '/').route('recovery.reset', ['token'=>$token], false);
            try {
                Notification::route('mail', $email)->notify(new ParticipantReset($url));
            } catch (\Throwable) {
                DB::table('password_resets')->where('token', $token)->delete();
                logger()->warning('Participant recovery notification failed.');
            }
        }

        return redirect()->route('recovery.request')->with('status',
            'Jika akun peserta aktif terdaftar, periksa email Anda. Jika tautan belum diterima, hubungi pengelola.');
    }

    public function reset(Request $request): RedirectResponse
    {
        abort_unless(config('recovery.enabled'), 404);
        $data = $request->validate([
            'token' => ['required', 'string', 'regex:/^[0-9a-f]{64}$/D'],
            'password' => ['required', 'string', 'confirmed', 'min:6', 'max:72'],
        ]);
        if (strlen($data['password']) > 72 || str_contains($data['password'], "\0")) {
            return back()->withErrors(['password'=>'Password tidak valid atau melebihi 72 byte.']);
        }

        $changed = DB::transaction(function () use ($data): bool {
            $resets = DB::table('password_resets')->where('token', $data['token'])
                ->where('used', 0)->where('expires_at', '>', DB::raw('NOW()'));
            $email = (clone $resets)->value('email');
            if (!$email) {
                return false;
            }
            // Maintain the same lock order as issuance. Staff require Verif synchronization.
            $account = User::where('email', $email)->where('peran', 'user')->where('aktif', 1)
                ->lockForUpdate()->first();
            if (!$account || $resets->where('email', $email)->update(['used'=>1]) !== 1) {
                return false;
            }
            DB::table('users')->where('id', $account->id)->update([
                'password'=>password_hash($data['password'], PASSWORD_BCRYPT),
            ]);

            return true;
        });

        if (!$changed) {
            return redirect()->route('recovery.request')->withErrors(['token'=>'Tautan tidak berlaku. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('status', 'Password diperbarui. Silakan masuk.');
    }
}
