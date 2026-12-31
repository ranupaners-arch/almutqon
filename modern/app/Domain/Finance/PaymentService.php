<?php
declare(strict_types=1);
namespace App\Domain\Finance;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Notification;
use App\Notifications\PaymentConfirmed;
use App\Domain\Notifications\WhatsAppOutbox;

final class PaymentService
{
    // Internal only. The legacy worker owns delivery; never call external services in a transaction.
    public function confirm(int $actorId, int $enrollmentId, string $method): string
    {
        if (!in_array($method, ['bank','qris','ewallet'], true)) {
            throw ValidationException::withMessages(['metode' => 'Metode pembayaran tidak valid.']);
        }
        $notify = false;
        $invoice = DB::transaction(function () use ($actorId, $enrollmentId, $method, &$notify): string {
            $this->authorize($actorId);
            $row = DB::table('pendaftar')->lockForUpdate()->find($enrollmentId);
            if (!$row) throw ValidationException::withMessages(['pendaftar' => 'Pendaftaran tidak ditemukan.']);
            if ($row->status_pembayaran === 'lunas' && $row->no_invoice !== '') return $row->no_invoice;
            // A revoked document needs an explicit restore/reconciliation policy before re-payment.
            if ($row->status_pembayaran !== 'lunas' && !empty($row->verif_token)) {
                throw ValidationException::withMessages(['pendaftar' => 'Dokumen lama perlu direkonsiliasi sebelum pelunasan ulang.']);
            }
            DB::select('SELECT pg_advisory_xact_lock(7183401)');
            require_once dirname(base_path()).'/config/pembayaran.php';
            $invoice = $row->no_invoice ?: \buat_no_invoice(DB::connection()->getPdo());
            if (DB::table('pendaftar')->where('no_invoice', $invoice)->where('id','<>',$enrollmentId)->exists()) {
                throw ValidationException::withMessages(['invoice' => 'Nomor invoice bertabrakan. Coba lagi.']);
            }
            DB::table('pendaftar')->where('id',$enrollmentId)->update([
                'status_pembayaran'=>'lunas','no_invoice'=>$invoice,
                'metode_pembayaran'=>$method,'tanggal_bayar'=>DB::raw('NOW()'),
            ]);
            $this->enqueue('doc_register',$enrollmentId);
            if (config('integrations.notifications.whatsapp_enabled')) {
                $confirmedAt = (string) DB::table('pendaftar')->where('id', $enrollmentId)->value('tanggal_bayar');
                app(WhatsAppOutbox::class)->enqueuePaymentConfirmed($enrollmentId, $invoice, $confirmedAt);
            }
            $notify = true;
            return $invoice;
        });
        if ($notify && config('integrations.notifications.email_enabled')) {
            $row = DB::table('pendaftar')->where('id', $enrollmentId)->first();
            if ($row && is_string($row->user_email) && filter_var($row->user_email, FILTER_VALIDATE_EMAIL)) {
                try {
                    Notification::route('mail', $row->user_email)->notify(new PaymentConfirmed(
                        (string) $row->enrollment_id, (string) $row->nama, (int) $row->biaya, $invoice
                    ));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }
        return $invoice;
    }

    public function cancel(int $actorId, int $enrollmentId): void
    {
        DB::transaction(function () use ($actorId,$enrollmentId): void {
            $this->authorize($actorId);
            $row = DB::table('pendaftar')->lockForUpdate()->find($enrollmentId);
            if (!$row) throw ValidationException::withMessages(['pendaftar'=>'Pendaftaran tidak ditemukan.']);
            if ($row->status_pembayaran !== 'lunas') return;
            DB::table('pendaftar')->where('id',$enrollmentId)->update([
                'status_pembayaran'=>'belum','metode_pembayaran'=>'','tanggal_bayar'=>null,
            ]);
            if (!empty($row->verif_token)) $this->enqueue('doc_revoke',$enrollmentId);
        });
    }

    private function authorize(int $actorId): void
    {
        $actor = User::query()->lockForUpdate()->find($actorId);
        if (!$actor || $actor->aktif !== 1 || $actor->peran !== 'admin') {
            throw new AuthorizationException();
        }
    }

    private function enqueue(string $kind,int $id): void
    {
        // Fail closed on a failed outbox insert: payment and job commit atomically.
        DB::statement("INSERT INTO verif_outbox (kind, ref_id) VALUES (?, ?)
            ON CONFLICT (kind, ref_id) WHERE status = 'pending' DO NOTHING",[$kind,$id]);
    }
}
