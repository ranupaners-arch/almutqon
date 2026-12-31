<?php
declare(strict_types=1);
namespace App\Domain\Identity;
final class VerifStaffSync
{
 private $client;
 public function __construct(?callable $transport=null)
 {
  require_once dirname(base_path()).'/src/Integration/VerifClient.php';
  $c=config('verif_staff',[]);
  $this->client=new \Almutqon\Integration\VerifClient((string)($c['url']??''),(string)($c['token']??''),$transport,10,5);
 }
 public function upsert(array $u):array
 {
  $nip=$this->nip($u);if($nip===''||($u['peran']??'')==='user')return $this->skip('identitas staf kosong');
  $id=(int)($u['id']??0);$legacy=(string)($u['id_pengajar']??'');
  if(($u['peran']??'')==='direktur')return $this->send('rename_id',['nip'=>$nip,'legacy_nip'=>$legacy,'almutqon_user_id'=>$id]);
  $labels=['admin'=>'Admin','koor_mubtadi'=>"Koordinator Marhalah Mubtadi'",'koor_mutawassith'=>'Koordinator Marhalah Mutawassith','koor_mahir'=>'Koordinator Marhalah Mahir','koor_mutafawwiq'=>'Koordinator Marhalah Mutafawwiq','pengajar'=>'Pengajar'];
  return $this->send('upsert',['nip'=>$nip,'nama_lengkap'=>(string)($u['name']??''),'jabatan'=>$labels[$u['peran']??'']??(string)($u['peran']??''),'email'=>(string)($u['email']??''),'role'=>($u['peran']??'')==='admin'?'admin':'staff','is_active'=>(int)($u['aktif']??1)===1?1:0,'almutqon_user_id'=>$id,'legacy_nip'=>$legacy]);
 }
 public function toggle(array $u):array
 {
  if(($u['peran']??'')==='direktur')return $this->skip('proteksi direktur');
  $nip=$this->nip($u);if($nip==='')return $this->skip('identitas staf kosong');
  return $this->send('toggle',['nip'=>$nip,'is_active'=>(int)($u['aktif']??1)===1?1:0,'almutqon_user_id'=>(int)($u['id']??0),'legacy_nip'=>(string)($u['id_pengajar']??'')]);
 }
 public function release(array $u):array
 {
  if(($u['peran']??'')==='direktur')return $this->skip('proteksi direktur');
  $nip=$this->nip($u);if($nip==='')return $this->skip('identitas staf kosong');
  return $this->send('toggle',['nip'=>$nip,'is_active'=>0,'hapus_tautan'=>1,'almutqon_user_id'=>(int)($u['id']??0),'legacy_nip'=>(string)($u['id_pengajar']??'')]);
 }
 public function updatePassword(array $u,string $hash):array
 {
  $nip=$this->nip($u);if($nip===''||$hash===''||password_get_info($hash)['algo']===0)return $this->skip('identitas staf atau hash tidak valid');
  return $this->send('update_password',['nip'=>$nip,'password_hash'=>$hash,'almutqon_user_id'=>(int)($u['id']??0)]);
 }
 private function send(string $action,array $fields):array
 {
  $c=config('verif_staff',[]);
  if(!($c['enabled']??false)||trim((string)($c['url']??''))===''||trim((string)($c['token']??''))==='')return $this->skip('sinkronisasi Verif dinonaktifkan');
  $r=$this->client->call($action,$fields,null,'staf');
  return ['ok'=>(bool)$r['ok'],'skipped'=>(bool)$r['skipped'],'error'=>(string)$r['error'],'data'=>is_array($r['data']??null)?$r['data']:null];
 }
 private function nip(array $u):string{return trim((string)($u['staff_id']??$u['id_pengajar']??''));}
 private function skip(string $e):array{return ['ok'=>false,'skipped'=>true,'error'=>$e,'data'=>null];}
}