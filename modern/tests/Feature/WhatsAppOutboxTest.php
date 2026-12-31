<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Notifications\WhatsAppOutbox;
use App\Notifications\WhatsAppDeliveryResult;
use App\Notifications\WhatsAppTransport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class WhatsAppOutboxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing',app()->environment());
        $this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());
        DB::beginTransaction();
        config(['integrations.notifications.whatsapp_enabled'=>false,'app.url'=>'https://synthetic.example.test']);
    }
    protected function tearDown(): void
    {
        if (DB::transactionLevel()>0) DB::rollBack();
        parent::tearDown();
    }
    private function enrollment(array $overrides=[]): int
    {
        return (int)DB::table('pendaftar')->insertGetId(array_merge([
            'program'=>'online','nama'=>'Synthetic participant','whatsapp'=>'08123456789',
            'metode'=>'Privat','biaya'=>298500,'enrollment_id'=>'SYN'.str_pad((string)random_int(1,9999999),7,'0',STR_PAD_LEFT),
            'status_pembayaran'=>'belum','batas_bayar'=>now()->addHours(2),
        ],$overrides));
    }
    private function transport(WhatsAppDeliveryResult $result,array &$calls): WhatsAppTransport
    {
        return new class($result,$calls) implements WhatsAppTransport {
            private array $calls;
            public function __construct(private WhatsAppDeliveryResult $result,array &$calls) { $this->calls =& $calls; }
            public function send(string $recipient,string $message,string $eventKey): WhatsAppDeliveryResult
            {
                $this->calls[]=compact('recipient','message','eventKey');
                return $this->result;
            }
        };
    }
    public function test_gate_and_idempotent_registration_preview(): void
    {
        $id=$this->enrollment();$outbox=app(WhatsAppOutbox::class);
        $outbox->enqueueRegistration($id);
        $this->assertSame(0,DB::table('whatsapp_outbox')->count());
        config(['integrations.notifications.whatsapp_enabled'=>true]);
        $outbox->enqueueRegistration($id);$outbox->enqueueRegistration($id);
        $this->assertSame(1,DB::table('whatsapp_outbox')->where('event_key','registration:'.$id)->count());
        $preview=$outbox->preview('registration:'.$id);
        $this->assertSame('628123456789',$preview['recipient']);
        $legacyId=DB::table('pendaftar')->where('id',$id)->value('enrollment_id');
        $this->assertStringContainsString('/pages/bayar/tunggu.php?id='.$legacyId,$preview['message']);
        $this->assertSame(0,DB::table('whatsapp_outbox')->where('status','sent')->count());
    }
    public function test_reminder_window_filters_status_deadline_and_existing_marker(): void
    {
        config(['integrations.notifications.whatsapp_enabled'=>true]);
        $now=Carbon::parse('2027-01-02 12:00:00');
        $eligible=$this->enrollment(['batas_bayar'=>$now->copy()->addHours(3)]);
        $this->enrollment(['status_pembayaran'=>'lunas','batas_bayar'=>$now->copy()->addHour()]);
        $this->enrollment(['status_pembayaran'=>'pending','batas_bayar'=>$now->copy()->addHours(3)->addSecond()]);
        $this->enrollment(['status_pembayaran'=>'belum','batas_bayar'=>$now->copy()->subSecond()]);
        $this->enrollment(['status_pembayaran'=>'belum','batas_bayar'=>$now->copy()->addHour(),'wa_reminder_at'=>$now]);
        $outbox=app(WhatsAppOutbox::class);
        $this->assertSame(1,$outbox->queueDueReminders($now));
        $this->assertSame(0,$outbox->queueDueReminders($now));
        $this->assertSame('reminder:'.$eligible,DB::table('whatsapp_outbox')->value('event_key'));
    }
    public function test_payment_preview_preserves_invoice_and_legacy_receipt_url(): void
    {
        config(['integrations.notifications.whatsapp_enabled'=>true]);
        $id=$this->enrollment(['status_pembayaran'=>'lunas','no_invoice'=>'INV-SYN-2027-1']);
        $outbox=app(WhatsAppOutbox::class);
        $outbox->enqueuePaymentConfirmed($id,'INV-SYN-2027-1',now()->format('Y-m-d H:i:s'));
        $preview=$outbox->preview(DB::table('whatsapp_outbox')->value('event_key'));
        $this->assertSame('payment_confirmed',$preview['kind']);
        $this->assertStringContainsString('Status: LUNAS',$preview['message']);
        $this->assertStringContainsString('INV-SYN-2027-1',$preview['message']);
        $this->assertStringContainsString('/pages/bayar/struk-pdf.php?no=INV-SYN-2027-1',$preview['message']);
        $this->assertSame('628123456789',$preview['recipient']);
    }
    public function test_ambiguous_result_requires_reconciliation_and_is_not_retried(): void
    {
        config(['integrations.notifications.whatsapp_enabled'=>true]);
        $id=$this->enrollment();$outbox=app(WhatsAppOutbox::class);$outbox->enqueueRegistration($id);
        $calls=[];$fake=$this->transport(WhatsAppDeliveryResult::unknown(),$calls);
        $this->assertSame('reconcile',$outbox->deliver('registration:'.$id,$fake));
        $this->assertSame('not_pending',$outbox->deliver('registration:'.$id,$fake));
        $this->assertCount(1,$calls);
        $this->assertSame('reconcile',DB::table('whatsapp_outbox')->value('status'));
        $this->assertSame('ambiguous',DB::table('whatsapp_outbox')->value('last_error'));
        $this->assertStringNotContainsString('08123456789',DB::table('whatsapp_outbox')->value('last_error'));
    }
    public function test_definitive_retry_then_success_marks_reminder_once(): void
    {
        config(['integrations.notifications.whatsapp_enabled'=>true]);
        $id=$this->enrollment();$outbox=app(WhatsAppOutbox::class);
        $outbox->queueDueReminders(now());$key='reminder:'.$id;$calls=[];
        $retry=$this->transport(WhatsAppDeliveryResult::rejected('rate_limited',true),$calls);
        $this->assertSame('retry',$outbox->deliver($key,$retry));
        $this->assertSame('pending',DB::table('whatsapp_outbox')->value('status'));
        DB::table('whatsapp_outbox')->where('event_key',$key)->update(['next_attempt_at'=>now()->subSecond()]);
        $success=$this->transport(WhatsAppDeliveryResult::accepted(),$calls);
        $this->assertSame('sent',$outbox->deliver($key,$success));
        $this->assertNotNull(DB::table('pendaftar')->where('id',$id)->value('wa_reminder_at'));
        $this->assertSame('not_pending',$outbox->deliver($key,$success));
        $this->assertCount(2,$calls);
        $this->assertSame('628123456789',$calls[0]['recipient']);
        $this->assertStringContainsString('/pages/bayar/tunggu.php?id='.$id,$calls[0]['message']);
    }
}
