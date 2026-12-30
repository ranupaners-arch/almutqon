<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PortalDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing',app()->environment());
        $this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());
        DB::beginTransaction();
    }
    protected function tearDown(): void
    {
        if(DB::transactionLevel()>0) DB::rollBack();
        parent::tearDown();
    }
    public function test_student_dashboard_does_not_show_unpaid_or_foreign_materials(): void
    {
        $id=DB::table('users')->insertGetId(['name'=>'Student','email'=>'student-'.bin2hex(random_bytes(6)).'@example.test']);
        $user=User::findOrFail($id);
        DB::table('pendaftar')->insert([
            ['user_id'=>$id,'program'=>'online','nama'=>'Student','whatsapp'=>'0','status_pembayaran'=>'lunas'],
            ['user_id'=>$id,'program'=>'offline','nama'=>'Student','whatsapp'=>'0','status_pembayaran'=>'belum'],
        ]);
        DB::table('materi_kursus')->insert([
            ['program'=>'online','judul'=>'ALLOWED-MATERIAL','path_file'=>'fake.pdf'],
            ['program'=>'offline','judul'=>'DENIED-MATERIAL','path_file'=>'fake.pdf'],
        ]);
        $this->actingAs($user)->get('/portal/peserta')->assertOk()
            ->assertSee('ALLOWED-MATERIAL')->assertDontSee('DENIED-MATERIAL');
        $this->get('/portal/pengajar')->assertForbidden();
    }
}
