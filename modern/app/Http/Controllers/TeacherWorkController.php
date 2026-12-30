<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Domain\Academic\EnrollmentAccess;
use App\Domain\Academic\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

final class TeacherWorkController
{
    public function materials(Request $request)
    {
        $account=$request->user();
        $materials=DB::table('materi_kursus')->orderBy('program')->orderByDesc('created_at')->paginate(30);
        return view('portal.materials',compact('account','materials'));
    }

    public function storeMaterial(Request $request,PrivateFiles $files)
    {
        $data=$request->validate([
            'judul'=>['required','string','max:255'],
            'program'=>['required',Rule::in(['offline','online','dauroh'])],
            'file_materi'=>['required','file','max:10240'],
        ]);
        $stored=null;
        try {
            DB::transaction(function()use($data,$request,$files,&$stored):void {
                $stored=$files->storeMaterial($data['file_materi']);
                $user=$request->user();
                $oleh=mb_strimwidth($user->name.' ('.($user->staff_id??$user->id_pengajar??'-').')',0,100,'');
                DB::table('materi_kursus')->insert([
                    'program'=>$data['program'],
                    'judul'=>trim($data['judul']),
                    'path_file'=>$stored['path'],
                    'diunggah_oleh'=>$oleh,
                ]);
            });
        } catch(Throwable $e) {
            if($stored!==null) @unlink($stored['full']);
            throw $e;
        }
        return redirect()->route('portal.materials')->with('success','Materi berhasil dikirim.');
    }

    public function tasks(Request $request,EnrollmentAccess $access)
    {
        $account=$request->user();
        $tasks=$access->assignedTasks($account)->where('hapus_pengajar',0)->orderByDesc('id')->paginate(30);
        return view('portal.tasks',compact('account','tasks'));
    }

    public function grade(Request $request,int $id,EnrollmentAccess $access)
    {
        $data=$request->validate(['status_review'=>['required',Rule::in(['pending','acc','revisi'])],
            'nilai'=>['nullable',Rule::in(['A+','A','A-','B+','B','B-','C+','C','D','E'])]]);
        $user=$request->user();$grade=$data['nilai']??null;$status=$data['status_review'];
        if($grade!==null&&$status==='pending') $status='acc';
        $changed=$access->assignedTasks($user)->where('id',$id)->where('hapus_pengajar',0)->update([
            'status_review'=>$status,'nilai'=>$grade,'dinilai_oleh'=>mb_strimwidth($user->name.' ('.($user->staff_id??$user->id_pengajar??'-').')',0,100,''),
            'dinilai_pada'=>DB::raw('NOW()'),
        ]);
        abort_unless($changed,404);
        return redirect()->route('portal.tasks')->with('success','Penilaian tersimpan.');
    }

    public function plans(Request $request)
    {
        $account=$request->user();
        $plans=DB::table('rpp as r')->leftJoin('users as u','u.id','=','r.pengajar_id')
            ->select('r.*','u.name as teacher')->orderByDesc('r.id')->paginate(30);
        $materials=DB::table('materi_kursus')->orderBy('judul')->get(['id','judul','program']);
        return view('portal.plans',compact('account','plans','materials'));
    }

    public function addPlan(Request $request)
    {
        $data=$request->validate(['program'=>['required',Rule::in(['offline','online','dauroh'])],
            'judul'=>'required|string|max:255','tujuan'=>'nullable|string|max:5000','kegiatan'=>'nullable|string|max:10000',
            'durasi'=>'nullable|integer|min:1|max:2147483647','tanggal'=>'nullable|date_format:Y-m-d','materi_id'=>'nullable|integer|min:1']);
        if(!empty($data['materi_id'])&&!DB::table('materi_kursus')->where('id',$data['materi_id'])->where('program',$data['program'])->exists())
            throw ValidationException::withMessages(['materi_id'=>'Materi tidak sesuai program.']);
        DB::table('rpp')->insert([...$data,'pengajar_id'=>$request->user()->id]);
        return redirect()->route('portal.plans');
    }

    public function deletePlan(Request $request,int $id)
    {
        $user=$request->user();$query=DB::table('rpp')->where('id',$id);
        if($user->peran!=='direktur')$query->where('pengajar_id',$user->id);
        abort_unless($query->delete(),404);
        return redirect()->route('portal.plans');
    }

    public function attendance(Request $request)
    {
        $account=$request->user();
        $data=$request->validate(['program'=>['nullable',Rule::in(['offline','online','dauroh'])],'tanggal'=>'nullable|date_format:Y-m-d']);
        $program=$data['program']??'offline';$date=$data['tanggal']??date('Y-m-d');
        $students=DB::table('pendaftar')->where('program',$program)->where('status_pembayaran','lunas')->orderBy('nama')->get(['id','nama','enrollment_id']);
        $marks=DB::table('absensi')->where('tanggal',$date)->whereIn('pendaftar_id',$students->pluck('id'))->pluck('status','pendaftar_id');
        return view('portal.attendance',compact('account','program','date','students','marks'));
    }

    public function saveAttendance(Request $request)
    {
        $data=$request->validate(['program'=>['required',Rule::in(['offline','online','dauroh'])],
            'tanggal'=>'required|date_format:Y-m-d','hadir'=>'required|array|max:1000',
            'hadir.*'=>['required',Rule::in(['hadir','izin','sakit','alpa'])]]);
        $user=$request->user();
        DB::transaction(function()use($data,$user):void{
            $ids=array_keys($data['hadir']);
            foreach($ids as $id) if(!ctype_digit((string)$id)||(int)$id<1) throw ValidationException::withMessages(['hadir'=>'ID peserta tidak valid.']);
            $allowed=DB::table('pendaftar')->where('program',$data['program'])->where('status_pembayaran','lunas')
                ->whereIn('id',$ids)->lockForUpdate()->pluck('id')->map(fn($id)=>(string)$id)->all();
            foreach($ids as $id) if(!in_array((string)$id,$allowed,true)) throw ValidationException::withMessages(['hadir'=>'Peserta tidak valid atau belum lunas.']);
            $rows=[];
            foreach($data['hadir'] as $id=>$status)$rows[]=['pendaftar_id'=>$id,'tanggal'=>$data['tanggal'],'status'=>$status,
                'dicatat_oleh'=>mb_strimwidth($user->name.' ('.($user->staff_id??$user->id_pengajar??'-').')',0,100,'')];
            DB::table('absensi')->upsert($rows,['pendaftar_id','tanggal'],['status','dicatat_oleh']);
        });
        return redirect()->route('portal.attendance',['program'=>$data['program'],'tanggal'=>$data['tanggal']]);
    }
}
