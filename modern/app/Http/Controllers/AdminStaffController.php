<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Domain\Identity\IdentityService;
use App\Domain\Identity\VerifStaffSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;
final class AdminStaffController
{
 private const ROLES=['admin','direktur','koor_mubtadi','koor_mutawassith','koor_mahir','koor_mutafawwiq','pengajar'];
 public function index(Request $r)
 {
  $account=$r->user();$staff=DB::table('users')->where('peran','<>','user')->orderByDesc('created_at')->paginate(30);
  $total=$staff->total();$active=DB::table('users')->where('peran','<>','user')->where('aktif',1)->count();
  $directors=DB::table('users')->where('peran','direktur')->count();
  $coordinators=DB::table('users')->whereIn('peran',['koor_mubtadi','koor_mutawassith','koor_mahir','koor_mutafawwiq'])->count();
  return view('portal.admin-staff',compact('account','staff','total','active','directors','coordinators'));
 }
 public function upsert(Request $r,IdentityService $ids,VerifStaffSync $verif):RedirectResponse
 {
  $this->enabled();$d=$r->validate(['nama'=>['required','string','max:100'],'email'=>['required','email','max:150'],'password'=>['nullable','string'],'peran'=>['required',Rule::in(self::ROLES)]]);
  $name=trim($d['nama']);$email=trim($d['email']);$role=$d['peran'];$plain=(string)($d['password']??'');
  if($name===''||mb_strlen($name)>100)throw ValidationException::withMessages(['nama'=>'Nama staf tidak valid.']);
  $result=DB::transaction(function()use($ids,$name,$email,$role,$plain):array{
   $old=DB::table('users')->where('email',$email)->lockForUpdate()->first();
   if(!$old&&strlen($plain)<6)throw ValidationException::withMessages(['password'=>'Password akun baru minimal 6 karakter.']);
   if($old){
    $legacy=trim((string)($old->id_pengajar??''))?:$this->legacyId();
    $member=$ids->ensureMemberId((int)$old->id);$staff=trim((string)($old->staff_id??''));
    if($staff!==''&&preg_match('/^[0-9]{2}90[0-9]{6}$/',$staff)!==1)throw ValidationException::withMessages(['email'=>'Staff ID existing tidak valid; perlu peninjauan manual.']);
    if($staff==='')$staff=$ids->allocateStaffId((int)now()->format('Y'));
    DB::table('users')->where('id',$old->id)->update(['name'=>$name,'peran'=>$role,'id_pengajar'=>$legacy,'staff_id'=>$staff,'aktif'=>1]);
    return ['id'=>(int)$old->id,'created'=>false,'member'=>$member];
   }
   $member=$ids->allocateMemberId();$staff=$ids->allocateStaffId((int)now()->format('Y'));$legacy=$this->legacyId();
   $id=(int)DB::table('users')->insertGetId(['member_id'=>$member,'staff_id'=>$staff,'name'=>$name,'email'=>$email,'password'=>Hash::make($plain),'peran'=>$role,'id_pengajar'=>$legacy,'aktif'=>1]);
   return ['id'=>$id,'created'=>true,'member'=>$member];
  });
  $user=(array)DB::table('users')->where('id',$result['id'])->first();$sync=$verif->upsert($user);
  if($sync['ok']&&isset($sync['data']['id']))DB::table('users')->where('id',$result['id'])->update(['verif_staff_id'=>(int)$sync['data']['id']]);
  elseif(!$sync['ok']&&!$sync['skipped'])$this->queue($result['id'],'upsert',$user);
  return redirect()->route('portal.admin.staff')->with('success',$result['created']?'Staf ditambahkan.':'Akun dipromosikan ke peran staf.')->with('sync_warning',$this->syncMessage($sync));
 }
 public function toggle(Request $r,int $id,VerifStaffSync $verif):RedirectResponse
 {
  $this->enabled();abort_if($id===(int)$r->user()->id,403,'Tidak bisa menonaktifkan akun sendiri.');
  $user=DB::transaction(function()use($id):array{$old=DB::table('users')->where('id',$id)->where('peran','<>','user')->lockForUpdate()->first();abort_unless($old,404);
   DB::table('users')->where('id',$id)->update(['aktif'=>(int)$old->aktif===1?0:1]);return (array)DB::table('users')->where('id',$id)->first();});
  $sync=$verif->toggle($user);if(!$sync['ok']&&!$sync['skipped'])$this->queue($id,'toggle',$user);
  return redirect()->route('portal.admin.staff')->with('success',(int)$user['aktif']===1?'Akses staf diaktifkan kembali.':'Akses staf dicabut.')->with('sync_warning',$this->syncMessage($sync));
 }
 public function resetPassword(Request $r,int $id,VerifStaffSync $verif):RedirectResponse
 {
  $this->enabled();$plain=bin2hex(random_bytes(4));$hash=Hash::make($plain);
  DB::transaction(function()use($id,$verif,$hash):void{$user=DB::table('users')->where('id',$id)->where('peran','<>','user')->lockForUpdate()->first();abort_unless($user,404);
   $sync=$verif->updatePassword((array)$user,$hash);
   if(!$sync['ok'])throw ValidationException::withMessages(['staff'=>'Password lokal tidak berubah karena sinkronisasi Verif gagal atau nonaktif.']);
   DB::table('users')->where('id',$id)->update(['password'=>$hash]);});
  return redirect()->route('portal.admin.staff')->with('success','Password reset berhasil; berikan secara aman.')->with('reset_password',$plain);
 }
 public function destroy(Request $r,int $id,VerifStaffSync $verif):RedirectResponse
 {
  $this->enabled();abort_if($id===(int)$r->user()->id,403,'Tidak bisa menghapus akun sendiri.');
  $user=DB::transaction(function()use($id):array{$row=DB::table('users')->where('id',$id)->where('peran','<>','user')->lockForUpdate()->first();abort_unless($row,404);
   $snapshot=(array)$row;DB::table('users')->where('id',$id)->delete();return $snapshot;});
  $sync=$verif->release($user);if(!$sync['ok']&&!$sync['skipped'])$this->queue($id,'lepas',$user);
  return redirect()->route('portal.admin.staff')->with('success','Data staf dihapus permanen.')->with('sync_warning',$this->syncMessage($sync));
 }
 private function enabled():void{abort_unless(config('portal.admin_staff_writes',false),404);}
 private function legacyId():string
 {
  for($i=0;$i<50;$i++){$id='PGJ-'.str_pad((string)random_int(1,9999),4,'0',STR_PAD_LEFT);if(!DB::table('users')->where('id_pengajar',$id)->exists())return $id;}
  return 'PGJ-'.substr((string)time(),-8);
 }
 private function queue(int $id,string $mode,array $user):void
 {
  $safe=array_intersect_key($user,array_flip(['id','staff_id','id_pengajar','peran','name','email','aktif']));
  try{DB::statement("INSERT INTO verif_outbox(kind,ref_id,payload) VALUES('staff_sync',?,CAST(? AS JSONB)) ON CONFLICT (kind,ref_id) WHERE status='pending' DO UPDATE SET payload=EXCLUDED.payload",[$id,json_encode(['mode'=>$mode,'user'=>$safe],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);}
  catch(Throwable $e){error_log('[admin-staff] unable to queue sync for account '.$id);}
 }
 private function syncMessage(array $sync):string
 {
  if($sync['ok'])return 'Sinkronisasi Verif berhasil.';
  if($sync['skipped'])return '';
  return 'Sinkronisasi Verif gagal; retry dicatat bila antrean tersedia.';
 }
}
