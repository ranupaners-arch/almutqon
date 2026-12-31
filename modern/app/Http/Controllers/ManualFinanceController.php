<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\Response;

final class ManualFinanceController
{
 private function enabled():void{abort_unless(config('portal.finance_pilot'),404);}
 private function instructionsEnabled():void{$this->enabled();abort_unless(config('manual_payments.enabled'),404);}
 public function myEnrollments(Request $request):View{
  $this->enabled();$u=$request->user();
  $rows=DB::table('pendaftar')->where(fn($q)=>$q->where('user_id',$u->id)->orWhere(fn($l)=>$l->whereNull('user_id')->where('user_email',$u->email)))->orderByDesc('id')->get(['id','enrollment_id','program','metode','biaya','status_pembayaran','no_invoice']);
  $rows->transform(static function ($row) { $row->enrollment_id = trim((string) $row->enrollment_id); return $row; });
  return view('portal.enrollments',compact('rows')+['account'=>$u]);
 }
 public function paymentStatus(Request $request,string $reference):View{
  $this->enabled();$u=$request->user();$reference=trim($reference);
  $row=DB::table('pendaftar')->where(fn($q)=>$q->where('enrollment_id',$reference)->when(ctype_digit($reference),fn($x)=>$x->orWhere('id',(int)$reference)))
   ->where(fn($q)=>$q->where('user_id',$u->id)->orWhere(fn($l)=>$l->whereNull('user_id')->where('user_email',$u->email)))->first();
  abort_if(!$row,404);$deadline=$row->batas_bayar?:date('Y-m-d H:i:s',strtotime($row->created_at)+86400);
  $expired=$row->status_pembayaran!=='lunas'&&strtotime($deadline)<time();
  $target=($row->status_pembayaran==='lunas'||$expired)?null:$this->target((string)$row->metode_pembayaran,(string)($row->kanal_pembayaran??''));
  return view('portal.payment-status',compact('row','deadline','expired','target')+['account'=>$u]);
 }
 public function legacyPaymentStatus(Request $request):View{$ref=trim((string)$request->query('id',$request->query('enrollment_id','')));abort_if($ref==='',404);return $this->paymentStatus($request,$ref);}
 public function donationForm():View{$this->instructionsEnabled();return view('public.donation');}
 public function storeDonation(Request $request):RedirectResponse{
  $this->instructionsEnabled();
  $d=$request->validate(['nama'=>['required','string','max:120'],'whatsapp'=>['required','string','max:30'],'jumlah'=>['required','integer','between:10000,2147483647'],'metode'=>['required','in:bank,qris,ewallet'],'bank_tujuan'=>['nullable','string','max:30'],'ewallet_tujuan'=>['nullable','string','max:30']]);
  $channel=$d['metode']==='bank'?(string)($d['bank_tujuan']??''):($d['metode']==='ewallet'?(string)($d['ewallet_tujuan']??''):'');
  $target=$this->target($d['metode'],$channel);abort_unless($target!==null,422,'Metode atau kanal belum dikonfigurasi.');
  $id=DB::table('donasi')->insertGetId(['user_email'=>(string)($request->user()?->email??''),'nama'=>trim($d['nama']),'whatsapp'=>trim($d['whatsapp']),'jumlah'=>(int)$d['jumlah'],'metode'=>$d['metode'],'kanal_pembayaran'=>$channel,'status'=>'pending','created_at'=>now()]);
  $unique=sprintf('%03d',$id%1000);
  $request->session()->put('donation_instruction',['jumlah'=>(int)$d['jumlah'],'unique'=>$unique,'total'=>(int)$d['jumlah']+(int)$unique,'target'=>$target]);
  return redirect()->route('donations.instructions');
 }
 public function donationInstructions(Request $request):Response{$this->instructionsEnabled();$instruction=$request->session()->get('donation_instruction');abort_unless(is_array($instruction),404);return response()->view('public.donation-instructions',compact('instruction'))->header('Cache-Control','no-store, private');}
 private function target(string $method,string $channel):?array{
  $c=config('manual_payments');if(!is_array($c)||!($c['enabled']??false))return null;
  if($method==='qris'){$img=(string)($c['qris_image']??'');return $img===''?null:['title'=>'QRIS','lines'=>[],'image'=>$img];}
  $entry=$method==='bank'?($c['bank_channels'][$channel]??null):($method==='ewallet'?($c['ewallet_channels'][$channel]??null):null);
  if(!is_array($entry)||trim((string)($entry['name']??''))===''||trim((string)($entry['number']??''))==='')return null;
  return ['title'=>($method==='bank'?'Transfer Bank ':'E-Wallet ').($entry['label']??$channel),'lines'=>[$entry['label']??$channel,$entry['number'],'a.n. '.$entry['name']],'image'=>''];
 }
 public function adminEnrollments(Request $request):View{
  $q=DB::table('pendaftar');$s=(string)$request->query('status','all');if(in_array($s,['baru','dihubungi'],true))$q->where('status',$s);
  $p=(string)$request->query('pembayaran','all');if(in_array($p,['belum','pending','lunas'],true))$q->where('status_pembayaran',$p);
  $term=trim((string)$request->query('q',''));if($term!=='')$q->where(fn($x)=>$x->where('nama','ilike','%'.$term.'%')->orWhere('enrollment_id','ilike','%'.$term.'%'));
  $rows=$q->orderByDesc('id')->paginate(30)->withQueryString();return view('portal.admin-enrollments',compact('rows','s','p','term')+['account'=>$request->user()]);
 }
 public function markContacted(int $id):RedirectResponse{abort_unless(DB::table('pendaftar')->where('id',$id)->exists(),404);DB::table('pendaftar')->where('id',$id)->update(['status'=>'dihubungi']);return back()->with('success','Status pendaftar diperbarui.');}
 public function adminDonations(Request $request):View{$rows=DB::table('donasi')->orderByDesc('id')->paginate(30);return view('portal.admin-donations',compact('rows')+['account'=>$request->user()]);}
 public function acceptDonation(int $id):RedirectResponse{$this->enabled();$n=DB::table('donasi')->where('id',$id)->where('status','pending')->update(['status'=>'diterima']);abort_unless($n===1,404);return back()->with('success','Donasi ditandai diterima.');}
 public function deleteDonation(int $id):RedirectResponse{$this->enabled();abort_unless(DB::table('donasi')->where('id',$id)->exists(),404);DB::table('donasi')->where('id',$id)->delete();return back()->with('success','Donasi dihapus.');}
}
