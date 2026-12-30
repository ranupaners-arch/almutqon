<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Domain\Enrollment\EnrollmentService;
use App\Domain\Finance\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class FinancePortalController
{
    public function create(Request $request)
    {
        abort_unless(config('portal.finance_pilot'),404);
        $account=$request->user();
        return view('portal.enroll',compact('account'));
    }
    public function store(Request $request,EnrollmentService $service)
    {
        abort_unless(config('portal.finance_pilot'),404);
        $service->register((int)$request->user()->id,$request->all());
        return redirect()->route('portal.student')->with('success','Pendaftaran pilot tersimpan.');
    }
    public function admin(Request $request)
    {
        $account=$request->user();
        $rows=DB::table('pendaftar')->orderByDesc('id')->paginate(30,[
            'id','nama','enrollment_id','program','metode','biaya','status_pembayaran','no_invoice','verif_status',
        ]);
        return view('portal.finance',compact('account','rows'));
    }
    public function confirm(Request $request,int $id,PaymentService $service)
    {
        abort_unless(config('portal.finance_pilot'),404);
        $data=$request->validate(['metode'=>'required|in:bank,qris,ewallet']);
        $service->confirm((int)$request->user()->id,$id,$data['metode']);
        return redirect()->route('portal.admin')->with('success','Pembayaran pilot dikonfirmasi.');
    }
    public function cancel(Request $request,int $id,PaymentService $service)
    {
        abort_unless(config('portal.finance_pilot'),404);
        $service->cancel((int)$request->user()->id,$id);
        return redirect()->route('portal.admin')->with('success','Pembayaran pilot dibatalkan.');
    }
    public function receipt(Request $request,int $id)
    {
        $account=$request->user();
        $q=DB::table('pendaftar')->where('id',$id)->where('status_pembayaran','lunas')->where('no_invoice','<>','');
        if($account->peran!=='admin'){
            $q->where(fn($query)=>$query->where('user_id',$account->id)
                ->orWhere(fn($legacy)=>$legacy->whereNull('user_id')->where('user_email',$account->email)));
        }
        $row=$q->first();abort_unless($row,404);
        require_once dirname(base_path()).'/config/pembayaran.php';
        require_once dirname(base_path()).'/config/pdf.php';
        $verification=$row->verif_status==='synced'&&!empty($row->verif_url)
            ?['url'=>$row->verif_url,'code'=>$row->verif_code??'']:null;
        $bytes=(new \StrukPdf())->struk((array)$row,\pembayaran_info(),'Admin Almutqon',$verification);
        return response($bytes,200,[
            'Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="struk-'.preg_replace('/[^A-Za-z0-9.-]/','_',$row->no_invoice).'.pdf"',
            'Cache-Control'=>'no-store, private','X-Content-Type-Options'=>'nosniff',
        ]);
    }
}
