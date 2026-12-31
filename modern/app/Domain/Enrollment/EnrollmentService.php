<?php
declare(strict_types=1);

namespace App\Domain\Enrollment;

use App\Domain\Identity\IdentityService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use App\Notifications\EnrollmentReceived;
use App\Domain\Notifications\WhatsAppOutbox;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class EnrollmentService
{
    public function __construct(private PricingService $pricing, private IdentityService $identity) {}

    /** Internal pilot only: no notification, payment confirmation or public write route. */
    public function register(int $userId, array $input): array
    {
        $data = Validator::make($input, [
            'program' => ['required', Rule::in(['offline','online','dauroh'])],
            'metode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:120'],
            'nama_panggilan' => ['nullable','string','max:100'],
            'jenis_kelamin' => ['required', Rule::in(($input['program'] ?? '') === 'dauroh' ? ['Umum','Banin','Banat'] : ['Laki-laki','Perempuan'])],
            'usia' => ['required','integer','between:1,120'],
            'whatsapp' => ['required','string','max:30'],
            'alamat' => ['nullable','string','max:255'],
            'instansi' => ['nullable','string','max:120'],
            'catatan' => ['nullable','string','max:5000'],
            'jumlah_peserta' => ['nullable','integer','between:0,2147483647'],
            'kode_diskon' => ['nullable','string','max:40'],
            'metode_bayar' => ['required', Rule::in(['bank','qris','ewallet'])],
            'kanal' => ['nullable','string','max:30'],
        ])->validate();
        $channel = $data['kanal'] ?? '';
        $validChannel = match ($data['metode_bayar']) {
            'bank' => in_array($channel, ['BSI','BRI','KROM','SEABANK'], true),
            'ewallet' => in_array($channel, ['ShopeePay','DANA','GoPay'], true),
            'qris' => $channel === '',
        };
        if (!$validChannel) {
            throw ValidationException::withMessages(['kanal' => 'Kanal pembayaran tidak valid.']);
        }
        $result = DB::transaction(function () use ($userId, $data, $channel): array {
            $user = User::query()->lockForUpdate()->find($userId);
            if (!$user || $user->aktif !== 1 || $user->peran !== 'user') {
                throw ValidationException::withMessages(['akun' => 'Akun peserta tidak aktif atau tidak valid.']);
            }
            $quote = $this->pricing->quote($data['program'], $data['metode'],
                (int) ($data['jumlah_peserta'] ?? 0), $data['kode_diskon'] ?? '', true);
            $memberId = $this->identity->ensureMemberId($userId);
            $enrollmentId = $this->identity->allocateEnrollmentId((int) date('Y'), $data['program'], '01');
            $id = DB::table('pendaftar')->insertGetId([
                'user_id' => $userId, 'user_email' => $user->email,
                'enrollment_id' => $enrollmentId, 'batch_code' => '01',
                'program' => $data['program'], 'metode' => $data['metode'],
                'nama' => trim($data['nama']), 'nama_panggilan' => trim($data['nama_panggilan'] ?? ''),
                'jenis_kelamin' => $data['jenis_kelamin'], 'usia' => $data['usia'],
                'whatsapp' => trim($data['whatsapp']), 'alamat' => trim($data['alamat'] ?? ''),
                'instansi' => trim($data['instansi'] ?? ''), 'catatan' => trim($data['catatan'] ?? ''),
                'jumlah_peserta' => $quote['jumlah_peserta'],
                'biaya_awal' => $quote['biaya_awal'], 'diskon_id' => $quote['diskon_id'],
                'diskon_nominal' => $quote['diskon_nominal'], 'kode_diskon' => $quote['kode_diskon'],
                'biaya' => $quote['biaya'], 'metode_pembayaran' => $data['metode_bayar'],
                'kanal_pembayaran' => $channel, 'batas_bayar' => DB::raw("NOW() + INTERVAL '24 hours'"),
                'status_pembayaran' => 'belum', 'no_invoice' => '',
            ]);
            if ($quote['diskon_id'] !== null) {
                DB::table('program_discounts')->where('id', $quote['diskon_id'])->increment('terpakai');
            }
            if (config('integrations.notifications.whatsapp_enabled')) {
                app(WhatsAppOutbox::class)->enqueueRegistration((int) $id);
            }
            return ['id' => $id, 'member_id' => $memberId, 'enrollment_id' => $enrollmentId, ...$quote];
        });
        if (config('integrations.notifications.email_enabled')) {
            $email = User::query()->whereKey($userId)->value('email');
            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                try {
                    Notification::route('mail', $email)->notify(new EnrollmentReceived(
                        (string) $result['enrollment_id'], (string) $data['nama'], (string) $data['program'],
                        (int) $result['biaya'], (string) $data['metode_bayar'], $channel
                    ));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }
        return $result;
    }
}
