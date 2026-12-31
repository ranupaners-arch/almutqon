<?php
namespace Tests\Feature;
use App\Domain\Identity\VerifStaffSync;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
final class AdminStaffManagementTest extends TestCase
{
 protected function setUp():void{parent::setUp();$this->assertSame('testing',app()->environment());$this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());DB::beginTransaction();config(['portal.admin_staff_writes'=>false,'verif_staff.enabled'=>false]);}
 protected function tearDown():void{if(DB::transactionLevel()>0)DB::rollBack();parent::tearDown();}
 private function account(string $role,bool $active=true):User
 {
  $id=DB::table('users')->insertGetId(['name'=>'Synthetic '.$role,'email'=>bin2hex(random_bytes(8)).'@example.test','password'=>Hash::make('synthetic-old-password'),'peran'=>$role,'aktif'=>$active?1:0,'staff_id'=>$role==='user'?null:'9890'.str_pad((string)random_int(1,999999),6,'0',STR_PAD_LEFT),'id_pengajar'=>$role==='user'?null:'PGJ-'.str_pad((string)random_int(1,9999),4,'0',STR_PAD_LEFT)]);
  return User::query()->findOrFail($id);
 }
 private function fakeVerif(callable $transport):void
 {
  config(['verif_staff.enabled'=>true,'verif_staff.url'=>'https://verif.example.test','verif_staff.token'=>'synthetic-token']);
  app()->instance(VerifStaffSync::class,new VerifStaffSync($transport));
 }
 private function successTransport(array &$calls):callable
 {
  return function(string $url,array $post,array $headers,int $timeout)use(&$calls):array{$calls[]=['url'=>$url,'post'=>$post,'headers'=>$headers,'timeout'=>$timeout];return [200,json_encode(['success'=>true,'data'=>['id'=>700+count($calls)]]),''];};
 }
 public function test_admin_only_staff_list_and_default_write_gate():void
 {
  $admin=$this->account('admin');$teacher=$this->account('pengajar');$inactive=$this->account('admin',false);
  $this->actingAs($admin)->get('/portal/admin/pengajar')->assertOk()->assertSee($teacher->email)->assertSee('dinonaktifkan secara default');
  $this->actingAs($teacher)->get('/portal/admin/pengajar')->assertForbidden();$this->actingAs($inactive)->get('/portal/admin/pengajar')->assertForbidden();
  $this->actingAs($admin)->post('/portal/admin/pengajar',['nama'=>'Synthetic new','email'=>'new-staff@example.test','password'=>'synthetic-new-password','peran'=>'pengajar'])->assertNotFound();
  $this->assertDatabaseMissing('users',['email'=>'new-staff@example.test']);
 }
 public function test_create_and_promote_allocate_legacy_ids_and_send_contract_fields():void
 {
  $admin=$this->account('admin');$existing=$this->account('user');$oldPassword=DB::table('users')->where('id',$existing->id)->value('password');
  config(['portal.admin_staff_writes'=>true]);$calls=[];$this->fakeVerif($this->successTransport($calls));
  $this->actingAs($admin)->post(route('portal.admin.staff.upsert'),['nama'=>'Synthetic teacher','email'=>'new-staff@example.test','password'=>'synthetic-new-password','peran'=>'koor_mubtadi'])->assertRedirect(route('portal.admin.staff'));
  $created=DB::table('users')->where('email','new-staff@example.test')->first();$this->assertNotNull($created);
  $this->assertSame('koor_mubtadi',$created->peran);$this->assertSame(1,(int)$created->aktif);
  $this->assertMatchesRegularExpression('/^[0-9]{10}$/',trim($created->member_id));$this->assertMatchesRegularExpression('/^[0-9]{2}90[0-9]{6}$/',trim($created->staff_id));
  $this->assertMatchesRegularExpression('/^PGJ-[0-9]{4}$/',$created->id_pengajar);$this->assertTrue(Hash::check('synthetic-new-password',$created->password));$this->assertSame(701,(int)$created->verif_staff_id);
  $post=$calls[0]['post'];$this->assertSame('staf',basename(parse_url($calls[0]['url'],PHP_URL_PATH),'.php'));$this->assertSame('upsert',$post['action']);
  $this->assertSame((string)$created->id,(string)$post['almutqon_user_id']);$this->assertSame('staff',$post['role']);$this->assertSame("Koordinator Marhalah Mubtadi'",$post['jabatan']);
  $this->assertArrayNotHasKey('password',$post);$this->assertArrayNotHasKey('password_hash',$post);
  $this->actingAs($admin)->post(route('portal.admin.staff.upsert'),['nama'=>'Promoted learner','email'=>$existing->email,'peran'=>'admin'])->assertRedirect(route('portal.admin.staff'));
  $promoted=DB::table('users')->where('id',$existing->id)->first();$this->assertSame('admin',$promoted->peran);$this->assertSame(1,(int)$promoted->aktif);
  $this->assertSame($oldPassword,$promoted->password);$this->assertNotEmpty(trim($promoted->member_id));$this->assertNotEmpty(trim($promoted->staff_id));$this->assertNotEmpty($promoted->id_pengajar);
  $this->assertSame(702,(int)$promoted->verif_staff_id);$this->assertSame('admin',$calls[1]['post']['role']);
 }
 public function test_verif_link_conflict_queues_safe_snapshot_without_plaintext_password():void
 {
  $admin=$this->account('admin');config(['portal.admin_staff_writes'=>true]);$plain='synthetic-not-for-queue';
  $this->fakeVerif(function(string $url,array $post,array $headers,int $timeout):array{return [409,json_encode(['success'=>false,'message'=>'synthetic link conflict']),''];});
  $this->actingAs($admin)->post(route('portal.admin.staff.upsert'),['nama'=>'Synthetic teacher','email'=>'queue-staff@example.test','password'=>$plain,'peran'=>'pengajar'])->assertRedirect(route('portal.admin.staff'))->assertSessionHas('sync_warning');
  $row=DB::table('users')->where('email','queue-staff@example.test')->first();$job=DB::table('verif_outbox')->where('kind','staff_sync')->where('ref_id',$row->id)->first();
  $this->assertNotNull($job);$payload=json_decode($job->payload,true);$this->assertSame('upsert',$payload['mode']);$this->assertArrayNotHasKey('password',$payload['user']);
  $this->assertArrayNotHasKey('password_hash',$payload['user']);$this->assertStringNotContainsString($plain,$job->payload);$this->assertTrue(Hash::check($plain,$row->password));
  $this->assertNull($row->verif_staff_id);
 }
 public function test_toggle_self_protection_and_delete_use_legacy_verif_contract():void
 {
  $admin=$this->account('admin');$staff=$this->account('pengajar');config(['portal.admin_staff_writes'=>true]);$calls=[];$this->fakeVerif($this->successTransport($calls));
  $this->actingAs($admin)->post(route('portal.admin.staff.toggle',$admin->id))->assertForbidden();
  $this->actingAs($admin)->post(route('portal.admin.staff.toggle',$staff->id))->assertRedirect(route('portal.admin.staff'));
  $this->assertSame(0,(int)DB::table('users')->where('id',$staff->id)->value('aktif'));$this->assertSame('toggle',$calls[0]['post']['action']);$this->assertSame(0,(int)$calls[0]['post']['is_active']);
  $this->actingAs($admin)->delete(route('portal.admin.staff.delete',$staff->id))->assertRedirect(route('portal.admin.staff'));
  $this->assertDatabaseMissing('users',['id'=>$staff->id]);$this->assertSame('toggle',$calls[1]['post']['action']);$this->assertSame(1,(int)$calls[1]['post']['hapus_tautan']);$this->assertSame(0,(int)$calls[1]['post']['is_active']);
 }
 public function test_failed_toggle_and_delete_outbox_has_only_safe_snapshot():void
 {
  $admin=$this->account('admin');$staff=$this->account('pengajar');config(['portal.admin_staff_writes'=>true]);
  $this->fakeVerif(function(string $url,array $post,array $headers,int $timeout):array{return [503,json_encode(['success'=>false,'message'=>'synthetic unavailable']),''];});
  $this->actingAs($admin)->post(route('portal.admin.staff.toggle',$staff->id))->assertRedirect(route('portal.admin.staff'));
  $this->actingAs($admin)->delete(route('portal.admin.staff.delete',$staff->id))->assertRedirect(route('portal.admin.staff'));
  $job=DB::table('verif_outbox')->where('kind','staff_sync')->where('ref_id',$staff->id)->where('status','pending')->first();$this->assertNotNull($job);
  $payload=json_decode($job->payload,true);$this->assertSame('lepas',$payload['mode']);$this->assertArrayNotHasKey('password',$payload['user']);$this->assertArrayNotHasKey('password_hash',$payload['user']);
 }
 public function test_password_reset_sends_hash_only_and_commits_local_after_verif_success():void
 {
  $admin=$this->account('admin');$staff=$this->account('pengajar');$old=DB::table('users')->where('id',$staff->id)->value('password');
  config(['portal.admin_staff_writes'=>true]);$calls=[];$this->fakeVerif($this->successTransport($calls));
  $response=$this->actingAs($admin)->post(route('portal.admin.staff.reset',$staff->id))->assertRedirect(route('portal.admin.staff'))->assertSessionHas('reset_password');
  $plain=$response->getSession()->get('reset_password');$row=DB::table('users')->where('id',$staff->id)->first();
  $this->assertNotSame($old,$row->password);$this->assertTrue(Hash::check($plain,$row->password));$this->assertSame('update_password',$calls[0]['post']['action']);
  $this->assertSame($row->password,$calls[0]['post']['password_hash']);$this->assertArrayNotHasKey('password',$calls[0]['post']);
  $this->assertStringNotContainsString($plain,json_encode($calls[0]['post']));$this->assertSame(0,DB::table('verif_outbox')->where('kind','staff_sync')->count());
 }
 public function test_failed_password_reset_leaves_local_hash_and_queue_unchanged():void
 {
  $admin=$this->account('admin');$staff=$this->account('pengajar');$old=DB::table('users')->where('id',$staff->id)->value('password');config(['portal.admin_staff_writes'=>true]);
  $this->fakeVerif(function(string $url,array $post,array $headers,int $timeout):array{return [503,json_encode(['success'=>false,'message'=>'synthetic rejection']),''];});
  $this->actingAs($admin)->post(route('portal.admin.staff.reset',$staff->id))->assertSessionHasErrors('staff');
  $this->assertSame($old,DB::table('users')->where('id',$staff->id)->value('password'));$this->assertSame(0,DB::table('verif_outbox')->where('kind','staff_sync')->count());
 }
 public function test_director_uses_rename_id_and_stays_manual_for_toggle():void
 {
  $admin=$this->account('admin');$director=$this->account('direktur');config(['portal.admin_staff_writes'=>true]);$calls=[];$this->fakeVerif($this->successTransport($calls));
  $this->actingAs($admin)->post(route('portal.admin.staff.upsert'),['nama'=>$director->name,'email'=>$director->email,'peran'=>'direktur'])->assertRedirect(route('portal.admin.staff'));
  $this->assertSame('rename_id',$calls[0]['post']['action']);
  $this->actingAs($admin)->post(route('portal.admin.staff.toggle',$director->id))->assertRedirect(route('portal.admin.staff'));$this->assertCount(1,$calls);
 }
}