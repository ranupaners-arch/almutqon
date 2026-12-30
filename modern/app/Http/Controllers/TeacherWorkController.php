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


    public function mentoring(Request $request)
    {
        $account=$request->user();
        if($request->isMethod('post')){
            abort_unless($account->peran==='direktur',403);
            if($request->has('tunjuk_wali')){
                $data=$request->validate(['pengajar_id'=>['required','integer','min:1'],
                    'tipe'=>['required',Rule::in(['privat','kelompok','dauroh'])],
                    'pendaftar_id'=>['nullable','integer','min:1'],
                    'program'=>['nullable',Rule::in(['offline','online','dauroh'])]]);
                abort_unless(DB::table('users')->where('id',$data['pengajar_id'])->where('peran','<>','user')->where('aktif',1)->exists(),422);
                if($data['tipe']==='privat'){
                    abort_unless(!empty($data['pendaftar_id'])&&DB::table('pendaftar')->where('id',$data['pendaftar_id'])->where('status_pembayaran','lunas')->exists(),422);
                    $participant=(int)$data['pendaftar_id'];$program=null;
                }else{
                    abort_unless(!empty($data['program']),422);
                    $participant=null;$program=$data['program'];
                }
                $duplicate=DB::table('perwalian')->where('pengajar_id',$data['pengajar_id'])->where('tipe',$data['tipe'])
                    ->when($participant!==null,fn($q)=>$q->where('pendaftar_id',$participant),
                        fn($q)=>$q->where('program',$program)->whereNull('pendaftar_id'))->exists();
                if($duplicate)return back()->withErrors(['tunjuk_wali'=>'Penunjukan tersebut sudah ada.']);
                DB::table('perwalian')->insert(['pengajar_id'=>$data['pengajar_id'],'pendaftar_id'=>$participant,'program'=>$program,'tipe'=>$data['tipe']]);
                return back()->with('success','Wali ditunjuk.');
            }
            if($request->has('cabut_wali')){
                $data=$request->validate(['cabut_wali'=>['required','integer','min:1']]);
                $deleted=DB::table('perwalian')->where('id',$data['cabut_wali'])->delete();
                return back()->with('success',$deleted?'Penunjukan wali dicabut.':'Data tidak ditemukan.');
            }
            abort(400);
        }
        $assignments=DB::table('perwalian as w')->leftJoin('users as u','u.id','=','w.pengajar_id')
            ->leftJoin('pendaftar as p','p.id','=','w.pendaftar_id')
            ->orderBy('w.tipe')->orderByDesc('w.id')
            ->get(['w.id','w.tipe','w.program','w.pendaftar_id','u.name as teacher','u.staff_id','u.id_pengajar',
                'p.nama as participant','p.enrollment_id']);
        $teachers=DB::table('users')->where('peran','<>','user')->where('aktif',1)->orderBy('name')
            ->get(['id','name','staff_id','id_pengajar']);
        $participants=DB::table('pendaftar')->where('status_pembayaran','lunas')->orderBy('nama')
            ->get(['id','nama','enrollment_id']);
        return view('portal.mentoring',compact('account','assignments','teachers','participants'));
    }

    public function attendanceReport(Request $request)
    {
        $data=$request->validate(['program'=>['nullable',Rule::in(['offline','online','dauroh'])],
            'dari'=>['nullable','date_format:Y-m-d'],'sampai'=>['nullable','date_format:Y-m-d']]);
        $account=$request->user();$program=$data['program']??'offline';
        $from=$data['dari']??date('Y-m-d',strtotime('-29 days'));$through=$data['sampai']??date('Y-m-d');
        if($from>$through)[$from,$through]=[$through,$from];
        $students=DB::table('pendaftar')->where('program',$program)->where('status_pembayaran','lunas')
            ->orderBy('nama')->get(['id','enrollment_id','nama','metode']);
        $ids=$students->pluck('id')->all();
        $marks=$ids===[]?collect():DB::table('absensi')->whereIn('pendaftar_id',$ids)
            ->whereBetween('tanggal',[$from,$through])->orderBy('tanggal')->get(['pendaftar_id','tanggal','status'])->groupBy('pendaftar_id');
        $agreements=$ids===[]?collect():DB::table('jadwal_sepakatan')
            ->where(fn($q)=>$q->where('program',$program)->whereNull('pendaftar_id'))
            ->orWhereIn('pendaftar_id',$ids)->get(['pendaftar_id','hari']);
        $programDays='';$participantDays=[];
        foreach($agreements as $row){
            if($row->pendaftar_id===null)$programDays=(string)$row->hari;
            else $participantDays[(int)$row->pendaftar_id]=(string)$row->hari;
        }
        $report=$students->map(function($student)use($marks,$programDays,$participantDays):object{
            $days=$participantDays[(int)$student->id]??$programDays;
            $allowed=$days===''?[]:array_map('trim',explode(',',$days));
            $rows=$marks->get($student->id,collect());
            $total=$rows->count();$present=$rows->where('status','hadir')->count();
            $outside=$allowed===[]?0:$rows->filter(fn($r)=>!in_array((int)date('N',strtotime($r->tanggal)),array_map(fn($d)=>['Senin'=>1,'Selasa'=>2,'Rabu'=>3,'Kamis'=>4,'Jumat'=>5,'Sabtu'=>6,'Minggu'=>7][$d]??0,$allowed),true))->count();
            return (object)['id'=>$student->id,'name'=>$student->nama,'enrollment_id'=>$student->enrollment_id,
                'days'=>$days,'total'=>$total,'present'=>$present,'izin'=>$rows->where('status','izin')->count(),
                'sakit'=>$rows->where('status','sakit')->count(),'alpa'=>$rows->where('status','alpa')->count(),
                'outside'=>$outside,'percent'=>$total>0?(int)round($present*100/$total):null];
        });
        return view('portal.attendance-report',compact('account','program','from','through','students','report','programDays','participantDays'));
    }

    public function saveAgreement(Request $request)
    {
        $days=['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
        $data=$request->validate(['program'=>['required',Rule::in(['offline','online','dauroh'])],
            'scope'=>['required','string','max:20'],'dari'=>['required','date_format:Y-m-d'],'sampai'=>['required','date_format:Y-m-d'],
            'hari'=>['nullable','array','max:7'],'hari.*'=>['string',Rule::in($days)]]);
        $csv=implode(',',array_values(array_unique($data['hari']??[])));
        DB::transaction(function()use($data,$csv):void{
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))',['schedule:'.$data['program'].':'.$data['scope']]);
            if($data['scope']==='program'){$participant=null;}
            elseif(ctype_digit($data['scope'])&&(int)$data['scope']>0){
                $participant=(int)$data['scope'];
                abort_unless(DB::table('pendaftar')->where('id',$participant)->where('program',$data['program'])
                    ->where('status_pembayaran','lunas')->exists(),404);
            }else abort(404);
            $query=DB::table('jadwal_sepakatan')->where('program',$data['program']);
            $participant===null?$query->whereNull('pendaftar_id'):$query->where('pendaftar_id',$participant);
            $existing=$query->lockForUpdate()->first();
            if($existing)DB::table('jadwal_sepakatan')->where('id',$existing->id)->update(['hari'=>$csv]);
            else DB::table('jadwal_sepakatan')->insert(['program'=>$data['program'],'pendaftar_id'=>$participant,'hari'=>$csv]);
        });
        return redirect()->route('portal.attendance.report',['program'=>$data['program'],'dari'=>$data['dari'],'sampai'=>$data['sampai']])
            ->with('success','Hari yang disepakati berhasil disimpan.');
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
