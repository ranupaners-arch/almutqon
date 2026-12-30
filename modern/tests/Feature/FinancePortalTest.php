<?php
namespace Tests\Feature;
use App\Models\User;
use App\Notifications\EnrollmentReceived;
use App\Notifications\PaymentConfirmed;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
final class FinancePortalTest extends TestCase
{
    protected function setUp():void{
        parent::setUp();$this->assertSame('testing',app()->environment());
        $this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());
        DB::beginTransaction();config(['portal.finance_pilot'=>true]);
    }
    protected function tearDown():void{if(DB::transactionLevel()>0)DB::rollBack();parent::tearDown();}
    private function account(string $role):User{
        return User::findOrFail(DB::table('users')->insertGetId(['name'=>'Test','email'=>bin2hex(random_bytes(8)).'@example.test','peran'=>$role]));
    }
    public function test_enrollment_confirm_and_receipt_access():void{
        Notification::fake();
        $this->assertFalse(config('integrations.notifications.email_enabled'));
        $user=$this->account('user');$admin=$this->account('admin');$other=$this->account('user');
        config(['integrations.notifications.email_enabled'=>true]);
        $this->actingAs($user)->post('/portal/peserta/daftar',[
            'program'=>'online','metode'=>'Privat','nama'=>'Test','jenis_kelamin'=>'Laki-laki','usia'=>20,'whatsapp'=>'0','metode_bayar'=>'qris',
        ])->assertRedirect(route('portal.student'));
        $id=DB::table('pendaftar')->where('user_id',$user->id)->value('id');
        Notification::assertSentOnDemand(EnrollmentReceived::class);
        $this->post('/portal/admin/pembayaran/'.$id.'/konfirmasi',['metode'=>'qris'])->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/pembayaran/'.$id.'/konfirmasi',['metode'=>'qris'])->assertRedirect(route('portal.admin'));
        Notification::assertSentOnDemand(PaymentConfirmed::class);
        $this->actingAs($other)->get('/portal/struk/'.$id)->assertNotFound();
        $this->actingAs($user)->get('/portal/struk/'.$id)->assertOk()->assertHeader('Content-Type','application/pdf');
    }
}
