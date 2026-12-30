<?php
declare(strict_types=1);

namespace App\Domain\Identity;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class GoogleAccountResolver
{
    public function __construct(private IdentityService $identity) {}

    public function resolve(GoogleOAuthIdentity $identity): User
    {
        $subject = trim($identity->subject);
        $email = strtolower(trim($identity->email));
        if ($subject === '' || strlen($subject) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 150 || !$identity->emailVerified) {
            throw ValidationException::withMessages(['identity' => 'Identitas Google tidak dapat diverifikasi.']);
        }

        try {
            $userId = DB::transaction(function () use ($subject, $email, $identity): int {
                $linked = User::query()->where('google_id', $subject)->lockForUpdate()->first();
                if ($linked) {
                    if ((int) $linked->aktif !== 1 || $linked->peran !== 'user') {
                        throw ValidationException::withMessages(['identity' => 'Akun tidak aktif atau tidak berhak masuk melalui Google.']);
                    }
                    return (int) $linked->id;
                }

                // Never take over a legacy/password account on email equality alone.
                if (User::query()->where('email', $email)->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages(['identity' => 'Akun dengan email ini sudah ada. Masuk dengan metode akun lama untuk meminta penautan terverifikasi.']);
                }

                $memberId = $this->identity->allocateMemberId();
                $name = trim($identity->name);
                if ($name === '') {
                    $name = (string) strtok($email, '@');
                }
                $name = mb_substr($name, 0, 100);

                return (int) DB::table('users')->insertGetId([
                    'member_id' => $memberId,
                    'name' => $name,
                    'email' => $email,
                    'password' => null,
                    'google_id' => $subject,
                    'peran' => 'user',
                    'aktif' => 1,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['identity' => 'Identitas Google sudah dipakai atau akun sedang berubah. Silakan masuk dengan metode akun lama.']);
        }

        return User::query()->findOrFail($userId);
    }
}
