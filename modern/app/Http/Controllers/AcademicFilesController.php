<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Domain\Academic\EnrollmentAccess;
use App\Domain\Academic\PrivateFiles;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class AcademicFilesController
{
    public function material(Request $request,int $id,EnrollmentAccess $access,PrivateFiles $files)
    {
        $row=DB::table('materi_kursus')->find($id);
        abort_unless($row,404);
        $user=$request->user();
        abort_unless(in_array($user->peran,User::STAFF_ROLES,true)
            || $access->paid($user)->where('program',$row->program)->exists(),404);
        return $this->download($files,'materi',$row->path_file,$row->judul);
    }

    public function journal(Request $request,int $id,EnrollmentAccess $access,PrivateFiles $files)
    {
        $user=$request->user();
        $query=$user->peran==='admin'
            ? DB::table('jurnal_peserta')
            : ($user->peran==='user'
                ? DB::table('jurnal_peserta')->where('user_email',$user->email)
                    ->where('hapus_user',0)->whereIn('pendaftar_id',$access->paid($user)->select('id'))
                : $access->assignedTasks($user)->where('hapus_pengajar',0));
        $row=$query->find($id);
        abort_unless($row,404);
        return $this->download($files,'jurnal',$row->path_file,$row->judul_jurnal);
    }

    public function uploadForm(Request $request,EnrollmentAccess $access)
    {
        $account=$request->user();
        $paid=$access->paid($account)->orderByDesc('id')->get(['id','enrollment_id','program','metode']);
        $teachers=User::query()->whereIn('peran',User::STAFF_ROLES)->where('aktif',1)->orderBy('name')->get(['id','name','staff_id','id_pengajar']);
        $totalTugas=DB::table('jurnal_peserta')->where('user_email',$account->email)
            ->where('hapus_user',0)->whereIn('pendaftar_id',$paid->pluck('id'))->count();
        return view('portal.upload',compact('account','paid','teachers','totalTugas'));
    }

    public function upload(Request $request,EnrollmentAccess $access,PrivateFiles $files)
    {
        $data=$request->validate(['pendaftar_id'=>'required|integer|min:1','pengajar_id'=>'required|integer|min:1',
            'judul_jurnal'=>'required|string|max:255','file_jurnal'=>'required|file|max:5120']);
        $user=$request->user();
        $stored=null;
        try{
            DB::transaction(function()use($data,$user,$access,$files,&$stored):void{
                if(!$access->paid($user)->lockForUpdate()->find($data['pendaftar_id']))
                    throw ValidationException::withMessages(['pendaftar_id'=>'Program bukan milik Anda atau belum lunas.']);
                if(!User::query()->whereIn('peran',User::STAFF_ROLES)->where('aktif',1)->whereKey($data['pengajar_id'])->lockForUpdate()->first())
                    throw ValidationException::withMessages(['pengajar_id'=>'Pengajar tidak aktif.']);
                $stored=$files->storeJournal($data['file_jurnal']);
                DB::table('jurnal_peserta')->insert(['user_email'=>$user->email,'pendaftar_id'=>$data['pendaftar_id'],
                    'pengajar_id'=>$data['pengajar_id'],'judul_jurnal'=>$data['judul_jurnal'],'path_file'=>$stored['path']]);
            });
        }catch(Throwable $e){
            if($stored!==null) @unlink($stored['full']);
            throw $e;
        }
        return redirect()->route('portal.student')->with('success','Tugas berhasil dikirim.');
    }

    public function hide(Request $request,int $id,EnrollmentAccess $access)
    {
        $user=$request->user();
        $changed=DB::table('jurnal_peserta')->where('id',$id)->where('user_email',$user->email)
            ->whereIn('pendaftar_id',$access->paid($user)->select('id'))->where('hapus_user',0)->update(['hapus_user'=>1]);
        abort_unless($changed,404);
        return redirect()->route('portal.student');
    }

    private function download(PrivateFiles $files,string $type,string $path,string $title)
    {
        $full=$files->resolve($type,$path);abort_unless($full,404);
        $name=(preg_replace('/[^A-Za-z0-9 _.-]/','_',$title) ?: 'dokumen').'.'.pathinfo($full,PATHINFO_EXTENSION);
        return response()->download($full,$name,['Content-Type'=>$files->mime($full),'Cache-Control'=>'no-store, private','X-Content-Type-Options'=>'nosniff']);
    }
}
