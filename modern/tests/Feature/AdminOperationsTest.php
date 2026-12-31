<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
final class AdminOperationsTest extends TestCase
{
    protected function setUp():void{parent::setUp();$this->assertSame('testing',app()->environment());$this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());DB::beginTransaction();config(['portal.admin_exports'=>false,'portal.admin_academic_writes'=>false]);}
    protected function tearDown():void{if(DB::transactionLevel()>0)DB::rollBack();parent::tearDown();}
    private function account(string $role):User{
        $id=DB::table('users')->insertGetId(['name'=>'Synthetic '.$role,'email'=>bin2hex(random_bytes(8)).'@example.test','password'=>password_hash('test-password-123',PASSWORD_DEFAULT),'peran'=>$role,'aktif'=>1,'staff_id'=>$role==='user'?null:'9891'.str_pad((string)random_int(1,999999),6,'0',STR_PAD_LEFT)]);
        return User::query()->findOrFail($id);
    }
    private function csv(array $headers,array $rows):string{
        $stream=fopen('php://temp','w+b');fwrite($stream,"\xEF\xBB\xBF");fputcsv($stream,$headers,';','"','');foreach($rows as $row)fputcsv($stream,$row,';','"','');rewind($stream);$content=(string)stream_get_contents($stream);fclose($stream);return $content;
    }
    public function test_admin_journal_page_is_admin_only_and_writes_default_off():void{
        $admin=$this->account('admin');$user=$this->account('user');
        $this->actingAs($admin)->get('/portal/admin/jurnal')->assertOk()->assertSee('Tugas peserta')->assertSee('Materi kursus')->assertSee('dinonaktifkan secara default');
        $this->actingAs($user)->get('/portal/admin/jurnal')->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/jurnal/materi',['judul'=>'Synthetic material','program'=>'online','file_materi'=>UploadedFile::fake()->create('modul.pdf',10,'application/pdf')])->assertNotFound();
        $this->assertSame(0,DB::table('materi_kursus')->where('judul','Synthetic material')->count());
    }
    public function test_admin_can_manage_private_material_and_download_any_journal():void{
        $admin=$this->account('admin');$teacher=$this->account('pengajar');$otherTeacher=$this->account('pengajar');$student=$this->account('user');
        $root=sys_get_temp_dir().'/almutqon-admin-'.bin2hex(random_bytes(8));$legacy=$root.'-legacy';
        mkdir($root.'/jurnal',0700,true);mkdir($root.'/materi',0700,true);mkdir($legacy,0700,true);
        config(['portal.storage_root'=>$root,'portal.legacy_assets_root'=>$legacy,'portal.admin_academic_writes'=>true]);
        try{
            file_put_contents($root.'/jurnal/synthetic.pdf','%PDF-1.4');
            $enrollment=DB::table('pendaftar')->insertGetId(['user_id'=>$student->id,'user_email'=>$student->email,'program'=>'online','nama'=>'Synthetic learner','whatsapp'=>'0800000000','status_pembayaran'=>'lunas']);
            $journal=DB::table('jurnal_peserta')->insertGetId(['user_email'=>$student->email,'pendaftar_id'=>$enrollment,'pengajar_id'=>$teacher->id,'judul_jurnal'=>'Synthetic assignment','path_file'=>'storage/jurnal/synthetic.pdf']);
            $this->actingAs($admin)->get('/portal/admin/jurnal')->assertOk()->assertSee('Synthetic assignment')->assertSee('Unduh tugas');
            $this->get('/portal/tugas/'.$journal.'/unduh')->assertOk()->assertDownload('Synthetic assignment.pdf');
            $this->actingAs($teacher)->get('/portal/tugas/'.$journal.'/unduh')->assertOk()->assertDownload('Synthetic assignment.pdf');
            $this->actingAs($otherTeacher)->get('/portal/tugas/'.$journal.'/unduh')->assertNotFound();
            $this->actingAs($admin)->post('/portal/admin/jurnal/materi',['judul'=>'Synthetic material','program'=>'online','file_materi'=>UploadedFile::fake()->create('modul.pdf',10,'application/pdf')])->assertRedirect(route('portal.admin.journals'));
            $material=DB::table('materi_kursus')->where('judul','Synthetic material')->first();$this->assertNotNull($material);
            $full=$root.'/materi/'.basename($material->path_file);$this->assertFileExists($full);
            $this->delete(route('portal.admin.journals.materials.delete',$material->id))->assertRedirect(route('portal.admin.journals'));
            $this->assertFalse(DB::table('materi_kursus')->where('id',$material->id)->exists());$this->assertFileDoesNotExist($full);
        }finally{foreach(glob($root.'/jurnal/*')?:[] as $file)@unlink($file);foreach(glob($root.'/materi/*')?:[] as $file)@unlink($file);@rmdir($root.'/jurnal');@rmdir($root.'/materi');@rmdir($root);@rmdir($legacy);}
    }
    public function test_exports_are_gated_admin_only_and_match_legacy_csv_contract():void{
        $admin=$this->account('admin');$user=$this->account('user');
        $this->actingAs($admin)->get('/portal/admin/ekspor/donasi.csv')->assertNotFound();
        config(['portal.admin_exports'=>true,'manual_payments.bank_channels'=>['BSI'=>['label'=>'BSI']]]);
        DB::table('donasi')->insert(['user_email'=>$user->email,'nama'=>'Synthetic donor','whatsapp'=>'0800000000','jumlah'=>25000,'metode'=>'bank','kanal_pembayaran'=>'BSI','status'=>'diterima','created_at'=>'2026-01-02 03:04:05']);
        DB::table('donasi')->insert(['user_email'=>$user->email,'nama'=>'Synthetic pending','whatsapp'=>'0800000000','jumlah'=>10000,'metode'=>'bank','kanal_pembayaran'=>'BSI','status'=>'pending','created_at'=>'2026-01-03 03:04:05']);
        $donations=$this->actingAs($admin)->get('/portal/admin/ekspor/donasi.csv');
        $donations->assertDownload('Laporan_Donasi_Diterima_'.now()->format('Ymd').'.csv')->assertHeader('Content-Type','text/csv; charset=UTF-8')
            ->assertHeader('Cache-Control','no-store, private')->assertStreamedContent($this->csv(['Tanggal','Nama','WhatsApp','Metode','Kanal Pembayaran','Jumlah'],[['2026-01-02 03:04:05','Synthetic donor','0800000000','Transfer Bank','BSI',25000]]));
        DB::table('pendaftar')->insert(['user_id'=>$user->id,'user_email'=>$user->email,'enrollment_id'=>'SYN000010','no_invoice'=>'INV-SYN-1','program'=>'online','nama'=>'Synthetic learner','whatsapp'=>'0800000000','metode'=>'Privat','metode_pembayaran'=>'bank','kanal_pembayaran'=>'BSI','biaya'=>32000,'status_pembayaran'=>'lunas','tanggal_bayar'=>'2026-01-02 03:04:05']);
        $payments=$this->get('/portal/admin/ekspor/pembayaran.csv');
        $payments->assertDownload('Laporan_Pembayaran_Kursus_'.now()->format('Ymd').'.csv')->assertHeader('Content-Type','text/csv; charset=UTF-8')
            ->assertStreamedContent($this->csv(['Enrollment ID','No Invoice','Tanggal Bayar','Nama','Program (Metode)','Kanal Pembayaran','Biaya'],[['SYN000010','INV-SYN-1','2026-01-02 03:04:05','Synthetic learner','Online Privat','Bank · BSI',32000]]));
        $this->actingAs($user)->get('/portal/admin/ekspor/pembayaran.csv')->assertForbidden();
    }
}
