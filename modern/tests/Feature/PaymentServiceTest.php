<?php
namespace Tests\Feature;

use App\Domain\Finance\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;

final class PaymentServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing',app()->environment());
        $this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());
        DB::beginTransaction();
    }
    protected function tearDown(): void
    {
        if (DB::transactionLevel()>0) DB::rollBack();
        parent::tearDown();
    }
    private function actor(string $role): int
    {
        return (int)DB::table('users')->insertGetId(['name'=>'Test','email'=>bin2hex(random_bytes(8)).'@example.test','peran'=>$role]);
    }
    private function enrollment(): int
    {
        return (int)DB::table('pendaftar')->insertGetId(['program'=>'online','nama'=>'Test','whatsapp'=>'0800000000','biaya'=>298500]);
    }
    public function test_confirmation_preserves_amount_and_invoice_and_queues_once(): void
    {
        config(['integrations.notifications.whatsapp_enabled' => true]);
        $admin=$this->actor('admin'); $id=$this->enrollment(); $service=app(PaymentService::class);
        $invoice=$service->confirm($admin,$id,'bank');
        $this->assertMatchesRegularExpression('/^INV-[0-9]{8}-[0-9]+$/',$invoice);
        $this->assertSame($invoice,$service->confirm($admin,$id,'qris'));
        $row=DB::table('pendaftar')->find($id);
        $this->assertSame('lunas',$row->status_pembayaran);
        $this->assertSame('bank',$row->metode_pembayaran);
        $this->assertSame(298500,(int)$row->biaya);
        $this->assertSame(1,DB::table('verif_outbox')->where('kind','doc_register')->where('ref_id',$id)->count());
        $this->assertSame(1,DB::table('whatsapp_outbox')->where('kind','payment_confirmed')->where('ref_id',$id)->count());
        DB::table('pendaftar')->where('id',$id)->update(['verif_token'=>str_repeat('a',64)]);
        $service->cancel($admin,$id);
        $row=DB::table('pendaftar')->find($id);
        $this->assertSame('belum',$row->status_pembayaran);
        $this->assertSame($invoice,$row->no_invoice);
        $this->assertSame(str_repeat('a',64),$row->verif_token);
        $this->assertSame(1,DB::table('verif_outbox')->where('kind','doc_revoke')->where('ref_id',$id)->count());
    }
    public function test_student_cannot_confirm_payment(): void
    {
        $id=$this->enrollment(); $actor=$this->actor('user');
        try {
            app(PaymentService::class)->confirm($actor,$id,'bank');
            $this->fail('Non-admin confirmed payment.');
        } catch (AuthorizationException $e) {
            $this->assertSame('belum',DB::table('pendaftar')->where('id',$id)->value('status_pembayaran'));
            $this->assertSame(0,DB::table('verif_outbox')->where('ref_id',$id)->count());
        }
    }
}
