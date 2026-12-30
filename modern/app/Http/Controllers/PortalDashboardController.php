<?php
declare(strict_types=1);
namespace App\Http\Controllers;

use App\Domain\Enrollment\EnrollmentRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class PortalDashboardController
{
    public function student(Request $request,EnrollmentRepository $repository): View
    {
        $account=$request->user();
        $enrollments=$repository->ownedBy((int)$account->id,$account->email);
        $paid=$enrollments->where('status_pembayaran','lunas');
        $programs=$paid->pluck('program')->unique()->values();
        $materials=DB::table('materi_kursus')->whereIn('program',$programs)->orderByDesc('created_at')
            ->limit(30)->get(['id','judul','program','created_at']);
        $agenda=DB::table('agenda')->whereIn('cakupan',['global',...$programs->all()])
            ->where('tanggal','>=',DB::raw('CURRENT_DATE'))->orderBy('tanggal')->orderBy('jam_mulai')
            ->limit(10)->get(['judul','tanggal','jam_mulai','cakupan']);
        $attendance=DB::table('absensi')->whereIn('pendaftar_id',$paid->pluck('id'))
            ->selectRaw("pendaftar_id, COUNT(*) AS total, COUNT(*) FILTER (WHERE status = 'hadir') AS hadir")
            ->groupBy('pendaftar_id')->get()->keyBy('pendaftar_id');
        $tasks=DB::table('jurnal_peserta')->whereIn('pendaftar_id',$paid->pluck('id'))
            ->where('user_email',$account->email)->where('hapus_user',0)->orderByDesc('id')
            ->limit(30)->get(['id','judul_jurnal','status_review','nilai']);
        return view('portal.student',compact('account','enrollments','paid','materials','agenda','attendance','tasks'));
    }
    public function studentCalendar(Request $request): View
    {
        $account=$request->user();
        $programs=DB::table('pendaftar')->where('status_pembayaran','lunas')
            ->where(fn($q)=>$q->where('user_id',$account->id)
                ->orWhere(fn($legacy)=>$legacy->whereNull('user_id')->where('user_email',$account->email)))
            ->distinct()->pluck('program')->filter()->values()->all();
        $agenda=DB::table('agenda')->whereIn('cakupan',['global',...$programs])
            ->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')
            ->get(['judul','tanggal','jam_mulai','jam_selesai','cakupan','lokasi','deskripsi']);
        $today=date('Y-m-d');
        $upcoming=$agenda->filter(fn($row)=>(string)$row->tanggal>=$today)->take(10)->values();
        $events=$agenda->map(fn($row)=>['date'=>(string)$row->tanggal,'title'=>(string)$row->judul,
            'time'=>(string)($row->jam_mulai??''),'location'=>(string)($row->lokasi??''),'scope'=>(string)$row->cakupan])->values();
        return view('portal.student-calendar',compact('account','agenda','upcoming','events'));
    }

    public function director(): View
    {
        $summary = DB::table('pendaftar')->selectRaw("
            COUNT(*) AS total,
            COUNT(*) FILTER (WHERE status_pembayaran = 'pending') AS pending,
            COUNT(*) FILTER (WHERE status_pembayaran = 'belum') AS unpaid,
            COUNT(*) FILTER (WHERE status_pembayaran = 'lunas') AS paid
        ")->first();

        return view('portal.director', compact('summary'));
    }

    public function agenda(Request $request): View
    {
        $account = $request->user();
        $agenda = DB::table('agenda')->where('tanggal', '>=', DB::raw('CURRENT_DATE'))
            ->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')->limit(50)
            ->get(['judul', 'tanggal', 'jam_mulai', 'jam_selesai', 'cakupan', 'lokasi', 'deskripsi']);

        return view('portal.agenda', compact('account', 'agenda'));
    }

    public function adminAgenda(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $account=$request->user();
        if($request->isMethod('post')){
            if($request->has('tambah_agenda')){
                $data=$request->validate([
                    'judul'=>['required','string','max:255'],'deskripsi'=>['nullable','string','max:5000'],
                    'tanggal'=>['required','date_format:Y-m-d'],'jam_mulai'=>['nullable','date_format:H:i'],
                    'jam_selesai'=>['nullable','date_format:H:i'],'lokasi'=>['nullable','string','max:255'],
                    'cakupan'=>['required',\Illuminate\Validation\Rule::in(['global','offline','online','dauroh'])],
                ]);
                DB::table('agenda')->insert(['judul'=>trim($data['judul']),'deskripsi'=>trim($data['deskripsi']??'')?:null,
                    'tanggal'=>$data['tanggal'],'jam_mulai'=>$data['jam_mulai']??null,'jam_selesai'=>$data['jam_selesai']??null,
                    'lokasi'=>trim($data['lokasi']??''),'cakupan'=>$data['cakupan']]);
                return redirect()->route('portal.admin.agenda')->with('success','Agenda berhasil ditambahkan.');
            }
            if($request->has('hapus_agenda')){
                $data=$request->validate(['hapus_agenda'=>['required','integer','min:1']]);
                $deleted=DB::table('agenda')->where('id',$data['hapus_agenda'])->delete();
                return redirect()->route('portal.admin.agenda')->with('success',$deleted?'Agenda dihapus.':'Agenda tidak ditemukan.');
            }
            abort(400);
        }
        $agenda=DB::table('agenda')->orderBy('tanggal')->orderBy('jam_mulai')->orderBy('id')
            ->get(['id','judul','deskripsi','tanggal','jam_mulai','jam_selesai','lokasi','cakupan']);
        $upcoming=$agenda->filter(fn($row)=>(string)$row->tanggal>=date('Y-m-d'))->count();
        return view('portal.admin-agenda',compact('account','agenda','upcoming'));
    }

    public function staffPerformance(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $account=$request->user();
        if($request->isMethod('post')){
            $data=$request->validate(['toggle_aktif'=>['required','integer','min:1']]);
            $target=DB::table('users')->where('id',$data['toggle_aktif'])->where('peran','<>','user')->first(['id','name','aktif']);
            if(!$target)return back()->withErrors(['toggle_aktif'=>'Data tidak ditemukan.']);
            if((int)$target->id===(int)$account->id)return back()->withErrors(['toggle_aktif'=>'Tidak bisa menonaktifkan akun sendiri.']);
            $new=(int)$target->aktif===1?0:1;
            DB::table('users')->where('id',$target->id)->update(['aktif'=>$new]);
            return back()->with('success',$new?'Akses '.$target->name.' diaktifkan kembali.':'Akses '.$target->name.' dicabut (revoke).');
        }
        $taskCounts=DB::table('jurnal_peserta')->selectRaw('status_review, COUNT(*) AS count')->groupBy('status_review')->pluck('count','status_review');
        $materialCounts=DB::table('materi_kursus')->selectRaw('program, COUNT(*) AS count')->groupBy('program')->pluck('count','program');
        $agendaCount=DB::table('agenda')->where('tanggal','>=',DB::raw('CURRENT_DATE'))->count();
        $paymentCounts=DB::table('pendaftar')->selectRaw('status_pembayaran, COUNT(*) AS count')->groupBy('status_pembayaran')->pluck('count','status_pembayaran');
        $staffList=DB::table('users')->where('peran','<>','user')->orderByDesc('created_at')->get(['id','staff_id','name','email','peran','id_pengajar','aktif']);
        $graded=DB::table('jurnal_peserta')->whereNotNull('dinilai_oleh')->selectRaw('dinilai_oleh, COUNT(*) AS count')->groupBy('dinilai_oleh')->pluck('count','dinilai_oleh');
        return view('portal.staff-performance',compact('account','taskCounts','materialCounts','agendaCount','paymentCounts','staffList','graded'));
    }

    public function teacher(Request $request): View
    {
        $account=$request->user();
        $stats=[
            'Materi kursus'=>DB::table('materi_kursus')->count(),
            'Agenda mendatang'=>DB::table('agenda')->where('tanggal','>=',DB::raw('CURRENT_DATE'))->count(),
            'Tugas perlu dinilai'=>DB::table('jurnal_peserta')->where('status_review','pending')->count(),
            'Tugas ACC'=>DB::table('jurnal_peserta')->where('status_review','acc')->count(),
        ];
        $plans=DB::table('rpp')->where('pengajar_id',$account->id)->orderByDesc('id')->limit(10)
            ->get(['judul','program','tanggal']);
        return view('portal.teacher',compact('account','stats','plans'));
    }
}
