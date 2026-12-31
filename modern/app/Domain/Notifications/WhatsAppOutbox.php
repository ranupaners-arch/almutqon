<?php
declare(strict_types=1);

namespace App\Domain\Notifications;

use App\Notifications\WhatsAppDeliveryResult;
use App\Notifications\WhatsAppTransport;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class WhatsAppOutbox
{
    private const MAX_ATTEMPTS = 8;

    public function enqueueRegistration(int $id): void
    {
        $this->enqueue('registration', $id, 'registration:'.$id);
    }

    public function enqueuePaymentConfirmed(int $id, string $invoice, string $confirmedAt): void
    {
        $this->enqueue('payment_confirmed', $id,
            'payment:'.$id.':'.$invoice.':'.sha1($confirmedAt));
    }

    public function queueDueReminders(DateTimeInterface $now): int
    {
        if (!config('integrations.notifications.whatsapp_enabled')) return 0;
        $upper = Carbon::instance($now)->copy()->addHours(3);
        $rows = DB::table('pendaftar')->whereIn('status_pembayaran', ['belum', 'pending'])
            ->whereNotNull('batas_bayar')->where('batas_bayar', '>', $now)
            ->where('batas_bayar', '<=', $upper)->whereNull('wa_reminder_at')
            ->orderBy('batas_bayar')->get(['id']);
        $queued = 0;
        foreach ($rows as $row) {
            $queued += $this->enqueue('payment_reminder', (int) $row->id, 'reminder:'.(int) $row->id) ? 1 : 0;
        }
        return $queued;
    }

    /** No provider is bound in the application; tests inject a recording fake only. */
    public function deliver(string $eventKey, WhatsAppTransport $transport): string
    {
        if (!config('integrations.notifications.whatsapp_enabled')) return 'disabled';
        $claim = DB::transaction(function () use ($eventKey): array|string {
            $event = DB::table('whatsapp_outbox')->where('event_key', $eventKey)->lockForUpdate()->first();
            if (!$event || $event->status !== 'pending') return 'not_pending';
            if (Carbon::parse($event->next_attempt_at)->isFuture()) return 'not_due';

            $row = DB::table('pendaftar')->where('id', $event->ref_id)->first();
            if (!$row || !$this->eligible($event->kind, $row, $event)) {
                DB::table('whatsapp_outbox')->where('id', $event->id)->update(['status'=>'cancelled','last_error'=>null]);
                return 'cancelled';
            }
            $recipient = self::normalizeRecipient((string) $row->whatsapp);
            if ($recipient === null) {
                DB::table('whatsapp_outbox')->where('id', $event->id)->update([
                    'status'=>'failed','attempts'=>(int)$event->attempts+1,'last_error'=>'invalid_recipient',
                ]);
                return 'failed';
            }

            DB::table('whatsapp_outbox')->where('id', $event->id)->update([
                'status'=>'processing','attempts'=>(int)$event->attempts+1,'last_error'=>null,
            ]);
            return ['id'=>(int)$event->id,'kind'=>$event->kind,'recipient'=>$recipient,
                'message'=>$this->message($event->kind,$row),'event_key'=>$eventKey,
                'attempts'=>(int)$event->attempts+1,'enrollment_id'=>(int)$row->id];
        });
        if (is_string($claim)) return $claim;

        try {
            $outcome = $transport->send($claim['recipient'],$claim['message'],$claim['event_key']);
        } catch (\Throwable) {
            $outcome = WhatsAppDeliveryResult::unknown();
        }

        if ($outcome->state === 'accepted') {
            DB::transaction(function () use ($claim): void {
                DB::table('whatsapp_outbox')->where('id',$claim['id'])->where('status','processing')
                    ->update(['status'=>'sent','last_error'=>null]);
                if ($claim['kind'] === 'payment_reminder') {
                    DB::table('pendaftar')->where('id',$claim['enrollment_id'])->whereNull('wa_reminder_at')
                        ->update(['wa_reminder_at'=>DB::raw('NOW()')]);
                }
            });
            return 'sent';
        }
        if ($outcome->state === 'unknown') {
            DB::table('whatsapp_outbox')->where('id',$claim['id'])->where('status','processing')
                ->update(['status'=>'reconcile','last_error'=>$outcome->code]);
            return 'reconcile';
        }
        if ($outcome->retryable && $claim['attempts'] < self::MAX_ATTEMPTS) {
            DB::table('whatsapp_outbox')->where('id',$claim['id'])->where('status','processing')->update([
                'status'=>'pending','next_attempt_at'=>now()->addMinutes(min(2 ** $claim['attempts'],360)),
                'last_error'=>$outcome->code,
            ]);
            return 'retry';
        }
        DB::table('whatsapp_outbox')->where('id',$claim['id'])->where('status','processing')
            ->update(['status'=>'failed','last_error'=>$outcome->code]);
        return 'failed';
    }

    public function preview(string $eventKey): ?array
    {
        $event = DB::table('whatsapp_outbox')->where('event_key',$eventKey)->first();
        $row = $event ? DB::table('pendaftar')->where('id',$event->ref_id)->first() : null;
        if (!$event || !$row || !$this->eligible($event->kind,$row,$event)) return null;
        return ['event_key'=>$event->event_key,'kind'=>$event->kind,
            'recipient'=>self::normalizeRecipient((string)$row->whatsapp),
            'message'=>$this->message($event->kind,$row)];
    }

    private function enqueue(string $kind,int $id,string $eventKey): bool
    {
        if ($id<=0 || !config('integrations.notifications.whatsapp_enabled')) return false;
        return DB::affectingStatement(
            'INSERT INTO whatsapp_outbox(event_key,kind,ref_id) VALUES(?,?,?) ON CONFLICT(event_key) DO NOTHING',
            [$eventKey,$kind,$id]
        ) === 1;
    }

    private function eligible(string $kind,object $row,object $event): bool
    {
        if ($kind==='registration') {
            return in_array($row->status_pembayaran,['belum','pending'],true)
                && $row->batas_bayar!==null && Carbon::parse($row->batas_bayar)->isFuture();
        }
        if ($kind==='payment_confirmed') {
            $prefix='payment:'.(int)$row->id.':'.(string)$row->no_invoice.':';
            return $row->status_pembayaran==='lunas' && $row->no_invoice!==''
                && str_starts_with((string)$event->event_key,$prefix);
        }
        if ($kind==='payment_reminder') {
            $deadline=$row->batas_bayar ? Carbon::parse($row->batas_bayar) : null;
            return in_array($row->status_pembayaran,['belum','pending'],true)
                && $row->wa_reminder_at===null && $deadline!==null
                && $deadline->isAfter(now()) && $deadline->lessThanOrEqualTo(now()->addHours(3));
        }
        return false;
    }

    private function message(string $kind,object $row): string
    {
        $label=match($row->program) {
            'offline'=>'Offline '.($row->metode?:''),'online'=>'Online '.($row->metode?:''),
            'dauroh'=>'Dauroh '.($row->metode?:''),default=>(string)$row->program,
        };
        $base=rtrim((string)config('app.url','http://almutqon.test'),'/');
        if ($kind==='registration') {
            $deadline=Carbon::parse($row->batas_bayar)->format('d M Y, H:i');
            $url=$base.'/pages/bayar/tunggu.php?id='.rawurlencode((string)($row->enrollment_id?:$row->id));
            return "Assalamu'alaikum {$row->nama},\n\n"
                ."Pengajuan program {$label} Anda telah kami terima.\n\n"
                .'Total bayar : Rp '.number_format((int)$row->biaya,0,',','.')."\n"
                .'Enrollment ID : '.($row->enrollment_id?:$row->id)."\n"
                ."Batas bayar : {$deadline} WIB (24 jam dari sekarang)\n\n"
                ."Lihat countdown & salin nomor rekening di sini:\n{$url}\n\n"
                ."Simpan pesan ini. Setelah membayar, konfirmasi ke admin: https://wa.me/6282258442647\n\n"
                .'-- Administrasi Al-Mutqon';
        }
        if ($kind==='payment_confirmed') {
            $url=$base.'/pages/bayar/struk-pdf.php?no='.rawurlencode((string)$row->no_invoice);
            return "Assalamu'alaikum {$row->nama},\n\n"
                ."Pembayaran kursus AL-MUTQON Anda telah kami terima. Status: LUNAS.\n\n"
                .'No. Invoice : '.$row->no_invoice."\n"
                .'Total       : Rp '.number_format((int)$row->biaya,0,',','.')."\n\n"
                ."Unduh struk/kwitansi resmi (PDF) di sini:\n{$url}\n\n"
                ."Selamat belajar — semoga ilmunya bermanfaat.\n\n"
                .'-- Administrasi Al-Mutqon';
        }
        $deadline=Carbon::parse($row->batas_bayar);
        $seconds=max(0,$deadline->getTimestamp()-now()->getTimestamp());
        $hours=intdiv($seconds,3600);$minutes=intdiv($seconds%3600,60);
        $remaining=$hours>0 ? "{$hours} jam {$minutes} menit" : "{$minutes} menit";
        $url=$base.'/pages/bayar/tunggu.php?id='.(int)$row->id;
        return "Assalamu'alaikum {$row->nama},\n\n"
            ."Waktu pembayaran program {$label} Anda TERSISA {$remaining} (batas: ".$deadline->format('d M Y, H:i')." WIB).\n\n"
            .'Total bayar : Rp '.number_format((int)$row->biaya,0,',','.')."\n\n"
            ."Segera selesaikan & salin nomor rekening di sini:\n{$url}\n\n"
            .'-- Administrasi Al-Mutqon';
    }

    public static function normalizeRecipient(string $raw): ?string
    {
        $digits=preg_replace('/[^0-9]/','',$raw);
        if (!is_string($digits)||$digits==='') return null;
        if (str_starts_with($digits,'0')) $digits='62'.substr($digits,1);
        elseif (str_starts_with($digits,'8')) $digits='62'.$digits;
        return str_starts_with($digits,'62') && strlen($digits)>=9 && strlen($digits)<=15 ? $digits : null;
    }
}
