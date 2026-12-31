<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\VerifStaffSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\View\View;

final class AccountSecurityController
{
    public function settings(Request $request): View
    {
        return view('portal.settings', ['account' => $request->user()]);
    }

    public function updateTheme(Request $request): JsonResponse
    {
        $data = $request->validate(['theme' => ['required', 'in:light,dark,system']]);
        DB::table('users')->where('id', $request->user()->id)->update(['theme' => $data['theme']]);
        return response()->json(['success' => true, 'theme' => $data['theme']]);
    }

    public function password(Request $request): View|RedirectResponse
    {
        $account = $request->user();
        $isStaff = in_array((string) $account->peran, \App\Models\User::STAFF_ROLES, true);
        if (!$request->isMethod('post')) {
            return view('portal.password', [
                'account' => $account,
                'isStaff' => $isStaff,
                'hasPassword' => filled($account->password),
            ]);
        }

        $confirmation = $isStaff ? 'password_konfirmasi' : 'konfirmasi_password';
        $hasPassword = filled($account->password);
        $rules = [
            'password_lama' => [$isStaff || $hasPassword ? 'required' : 'nullable', 'string', 'max:1024'],
            'password_baru' => ['required', 'string', $isStaff ? 'min:8' : 'min:6', 'max:255'],
            $confirmation => ['required', 'same:password_baru'],
        ];
        if ($isStaff) {
            $rules['password_baru'][] = 'regex:/[A-Za-z]/';
            $rules['password_baru'][] = 'regex:/[0-9]/';
        }
        $data = $request->validate($rules);

        if (($isStaff || $hasPassword) && !password_verify((string) ($data['password_lama'] ?? ''), (string) $account->password)) {
            throw ValidationException::withMessages(['password_lama' => 'Password saat ini salah. Silakan coba lagi.']);
        }

        $hash = password_hash($data['password_baru'], PASSWORD_DEFAULT);
        if ($isStaff) {
            $result = app(VerifStaffSync::class)->updatePassword([
                'id' => $account->id,
                'staff_id' => $account->staff_id,
                'id_pengajar' => $account->id_pengajar ?? '',
                'peran' => $account->peran,
            ], $hash);
            if (!($result['ok'] ?? false)) {
                throw ValidationException::withMessages([
                    'password_baru' => 'Perubahan sandi staf tidak disimpan karena sinkronisasi Verif tidak berhasil.',
                ]);
            }
        }

        DB::table('users')->where('id', $account->id)->update(['password' => $hash]);
        $request->session()->forget('google_link_confirmed');
        $request->session()->regenerate(true);
        return back()->with('success', 'Password berhasil diubah.');
    }
}
