<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class AcademicWorkflowTest extends TestCase
{
    protected function setUp():void{
        parent::setUp();$this->assertSame('testing',app()->environment());
        $this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());DB::beginTransaction();
    }
    protected function tearDown():void{
        if(DB::transactionLevel()>0)DB::rollBack();parent::tearDown();
    }
    private function account(string $role='user'):User{
        return User::findOrFail(DB::table('users')->insertGetId(['name'=>'Test','email'=>bin2hex(random_bytes(8)).'@example.test','peran'=>$role]));
    }
    private function enrollment(User $user,string $status='lunas'):int{
        return (int)DB::table('pendaftar')->insertGetId(['user_id'=>$user->id,'user_email'=>$user->email,'program'=>'offline','nama'=>'Test','whatsapp'=>'0','status_pembayaran'=>$status]);
    }
    public function test_attendance_report_filters_paid_students_and_saves_agreed_days():void{
        $teacher=$this->account('pengajar');$student=$this->account();$unpaid=$this->account();
        $paidId=$this->enrollment($student);$unpaidId=$this->enrollment($unpaid,'belum');
        DB::table('pendaftar')->where('id',$paidId)->update(['nama'=>'Paid report student']);
        DB::table('pendaftar')->where('id',$unpaidId)->update(['nama'=>'Unpaid report student']);
        DB::table('absensi')->insert([
            ['pendaftar_id'=>$paidId,'tanggal'=>'2026-12-28','status'=>'hadir'],
            ['pendaftar_id'=>$paidId,'tanggal'=>'2026-12-29','status'=>'izin'],
        ]);
        $this->actingAs($teacher)->post('/portal/pengajar/rekap',[
            'program'=>'offline','scope'=>'program','dari'=>'2026-12-28','sampai'=>'2026-12-29','hari'=>['Senin'],
        ])->assertRedirect(route('portal.attendance.report',['program'=>'offline','dari'=>'2026-12-28','sampai'=>'2026-12-29']));
        $this->get('/portal/pengajar/rekap?program=offline&dari=2026-12-28&sampai=2026-12-29')
            ->assertOk()->assertSee('Paid report student')->assertDontSee('Unpaid report student')
            ->assertSee('50%')->assertSee('1 di luar jadwal');
        $this->post('/portal/pengajar/rekap',[
            'program'=>'offline','scope'=>(string)$paidId,'dari'=>'2026-12-28','sampai'=>'2026-12-29','hari'=>['Selasa'],
        ])->assertRedirect();
        $this->assertSame('Selasa',DB::table('jadwal_sepakatan')->where('pendaftar_id',$paidId)->value('hari'));
        $this->actingAs($student)->get('/portal/pengajar/rekap')->assertForbidden();
    }
    public function test_rpp_ownership_and_attendance_scope():void{
        $teacher=$this->account('pengajar');$other=$this->account('pengajar');$student=$this->account();
        $paid=$this->enrollment($student);$unpaid=$this->enrollment($student,'belum');
        $this->actingAs($teacher)->post('/portal/pengajar/rpp',['program'=>'offline','judul'=>'Test lesson'])->assertRedirect(route('portal.plans'));
        $id=DB::table('rpp')->where('pengajar_id',$teacher->id)->value('id');
        $this->actingAs($other)->delete('/portal/pengajar/rpp/'.$id)->assertNotFound();
        $this->actingAs($teacher)->post('/portal/pengajar/absensi',['program'=>'offline','tanggal'=>'2026-12-30','hadir'=>[$paid=>'hadir']])->assertRedirect();
        $this->assertSame('hadir',DB::table('absensi')->where('pendaftar_id',$paid)->value('status'));
        $this->post('/portal/pengajar/absensi',['program'=>'offline','tanggal'=>'2026-12-30','hadir'=>[$unpaid=>'hadir']])->assertSessionHasErrors('hadir');
        $this->assertFalse(DB::table('absensi')->where('pendaftar_id',$unpaid)->exists());
        $this->actingAs($student)->post('/portal/pengajar/rpp',['program'=>'offline','judul'=>'Denied'])->assertForbidden();
    }
    public function test_assignment_review_is_scoped_to_teacher():void{
        $teacher=$this->account('pengajar');$other=$this->account('pengajar');$student=$this->account();
        $id=DB::table('jurnal_peserta')->insertGetId(['user_email'=>$student->email,'pendaftar_id'=>$this->enrollment($student),'pengajar_id'=>$teacher->id,'judul_jurnal'=>'Test','path_file'=>'fake.pdf']);
        $this->actingAs($other)->post('/portal/pengajar/tugas/'.$id.'/nilai',['status_review'=>'acc','nilai'=>'A'])->assertNotFound();
        $this->actingAs($teacher)->post('/portal/pengajar/tugas/'.$id.'/nilai',['status_review'=>'pending','nilai'=>'A'])->assertRedirect(route('portal.tasks'));
        $this->assertSame('acc',DB::table('jurnal_peserta')->where('id',$id)->value('status_review'));
        $this->actingAs($student)->post('/portal/peserta/tugas/'.$id.'/sembunyikan')->assertRedirect(route('portal.student'));
        $this->assertSame(1,(int)DB::table('jurnal_peserta')->where('id',$id)->value('hapus_user'));
    }
    public function test_teacher_material_management_preserves_private_storage_and_role_access():void{
        $teacher=$this->account('pengajar');$director=$this->account('direktur');$student=$this->account();
        $root=sys_get_temp_dir().'/almutqon-'.bin2hex(random_bytes(8));
        config(['portal.storage_root'=>$root,'portal.legacy_assets_root'=>$root]);
        try{
            $this->actingAs($teacher)->get('/portal/pengajar/materi')->assertOk()->assertSee('Kirim materi baru');
            $this->post('/portal/pengajar/materi',[
                'judul'=>'Modul sintetis','program'=>'online',
                'file_materi'=>UploadedFile::fake()->create('modul.pdf',10,'application/pdf'),
            ])->assertRedirect(route('portal.materials'))->assertSessionHas('success');
            $material=DB::table('materi_kursus')->where('judul','Modul sintetis')->first();
            $this->assertNotNull($material);
            $this->assertSame('online',$material->program);
            $this->assertStringStartsWith('storage/materi/materi_',$material->path_file);
            $stored=$root.'/materi/'.basename($material->path_file);
            $this->assertFileExists($stored);
            $this->actingAs($director)->get('/portal/pengajar/materi')->assertOk();
            $this->actingAs($student)->get('/portal/pengajar/materi')->assertForbidden();
            $this->actingAs($teacher)->post('/portal/pengajar/materi',['judul'=>'Invalid','program'=>'offline',
                'file_materi'=>UploadedFile::fake()->create('malware.txt',1,'text/plain')])->assertSessionHasErrors('file_materi');
        }finally{
            foreach(glob($root.'/materi/*')?:[] as $file)unlink($file);
            if(is_dir($root.'/materi'))rmdir($root.'/materi');
            if(is_dir($root))rmdir($root);
        }
    }
    public function test_material_download_denies_unpaid_and_resolves_private_file():void{
        $student=$this->account();$this->enrollment($student);
        $root=sys_get_temp_dir().'/almutqon-'.bin2hex(random_bytes(8));mkdir($root.'/materi',0700,true);file_put_contents($root.'/materi/example.pdf','%PDF-1.4');
        config(['portal.storage_root'=>$root,'portal.legacy_assets_root'=>$root]);
        try{
            $id=DB::table('materi_kursus')->insertGetId(['program'=>'offline','judul'=>'Allowed','path_file'=>'storage/materi/example.pdf']);
            $denied=DB::table('materi_kursus')->insertGetId(['program'=>'online','judul'=>'Denied','path_file'=>'storage/materi/example.pdf']);
            $this->actingAs($student)->get('/portal/materi/'.$id.'/unduh')->assertOk()->assertDownload('Allowed.pdf');
            $this->get('/portal/materi/'.$denied.'/unduh')->assertNotFound();
        }finally{unlink($root.'/materi/example.pdf');rmdir($root.'/materi');rmdir($root);}
    }
}
