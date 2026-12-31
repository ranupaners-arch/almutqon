<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Domain\Academic\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;
final class AdminAcademicController
{
    public function index(Request $request)
    {
        $account=$request->user();
        $tasks=DB::table('jurnal_peserta as j')->leftJoin('pendaftar as p','p.id','=','j.pendaftar_id')->leftJoin('users as u','u.id','=','j.pengajar_id')
            ->select('j.*','p.nama as nama_peserta','p.program as program_peserta','p.enrollment_id','u.name as nama_guru','u.staff_id','u.id_pengajar')
            ->orderByDesc('j.id')->paginate(30,['*'],'tugas_page');
        $totalTasks=DB::table('jurnal_peserta')->count();
        $pendingTasks=DB::table('jurnal_peserta')->where('status_review','pending')
            ->where(fn($q)=>$q->whereNull('nilai')->orWhere('nilai',''))->whereNull('dinilai_pada')->count();
        $materials=DB::table('materi_kursus')->orderByDesc('created_at')->paginate(30,['*'],'materi_page');
        return view('portal.admin-journals',compact('account','tasks','materials','totalTasks','pendingTasks'));
    }
    public function storeMaterial(Request $request,PrivateFiles $files):RedirectResponse
    {
        abort_unless(config('portal.admin_academic_writes',false),404);
        $data=$request->validate(['judul'=>['required','string','max:255'],'program'=>['required',Rule::in(['offline','online','dauroh'])],'file_materi'=>['required','file','max:10240']]);
        $stored=null;
        try{
            DB::transaction(function()use($data,$request,$files,&$stored):void{
                $stored=$files->storeMaterial($data['file_materi']);$account=$request->user();
                $oleh=mb_strimwidth($account->name.' ('.($account->staff_id??$account->id_pengajar??'-').')',0,100,'');
                DB::table('materi_kursus')->insert(['program'=>$data['program'],'judul'=>trim($data['judul']),'path_file'=>$stored['path'],'diunggah_oleh'=>$oleh]);
            });
        }catch(Throwable $exception){if($stored!==null)@unlink($stored['full']);throw $exception;}
        return redirect()->route('portal.admin.journals')->with('success','Materi ditambahkan.');
    }
    public function deleteMaterial(int $id,PrivateFiles $files):RedirectResponse
    {
        abort_unless(config('portal.admin_academic_writes',false),404);
        $row=DB::table('materi_kursus')->where('id',$id)->first(['path_file']);abort_if(!$row,404);
        DB::transaction(fn()=>DB::table('materi_kursus')->where('id',$id)->delete());
        $full=$files->resolve('materi',(string)$row->path_file);if($full!==null)@unlink($full);
        return redirect()->route('portal.admin.journals')->with('success','Materi dihapus.');
    }
}
