<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AdminProgramTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('almutqon_migration_test', DB::connection()->getDatabaseName());
        DB::beginTransaction();
        config(['portal.finance_pilot' => false, 'admin_program.writes_enabled' => false]);
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) DB::rollBack();
        parent::tearDown();
    }

    private function account(string $role): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Synthetic '.$role,
            'email' => bin2hex(random_bytes(8)).'@example.test',
            'password' => Hash::make('synthetic-test-password'),
            'peran' => $role, 'aktif' => 1,
            'staff_id' => $role === 'user' ? null : '9899'.str_pad((string)random_int(1, 999999), 6, '0', STR_PAD_LEFT),
        ]);
        return User::query()->findOrFail($id);
    }

    public function test_admin_get_is_read_only_and_non_admin_is_denied(): void
    {
        $admin = $this->account('admin');
        $user = $this->account('user');
        $this->actingAs($admin)->get('/admin/program.php')->assertOk()
            ->assertSee('Harga dan Sesi')->assertSee('Buat Diskon')->assertSee('dinonaktifkan');
        $this->actingAs($user)->get('/admin/program.php')->assertForbidden();
    }

    public function test_default_gate_blocks_all_three_write_actions(): void
    {
        $admin = $this->account('admin');
        $price = DB::table('program_prices')->first();
        $this->assertNotNull($price, 'Disposable test DB must contain legacy program_prices seed rows.');
        $discountId = DB::table('program_discounts')->insertGetId([
            'kode' => 'SYN'.strtoupper(bin2hex(random_bytes(5))), 'nama' => 'Synthetic toggle',
            'tipe' => 'nominal', 'nilai' => 1000, 'program' => 'semua', 'metode' => '',
        ]);
        $before = (int) DB::table('program_prices')->where('id', $price->id)->value('harga');

        $this->actingAs($admin)->post('/admin/program.php', [
            'simpan_program' => '1', 'id' => $price->id, 'harga' => $before + 1,
            'durasi_label' => 'Synthetic', 'min_peserta' => 1,
        ])->assertNotFound();
        $this->post('/admin/program.php', [
            'tambah_diskon' => '1', 'kode' => 'SYN'.strtoupper(bin2hex(random_bytes(5))),
            'nama' => 'Synthetic blocked', 'tipe' => 'nominal', 'nilai' => 5000, 'program' => 'semua',
        ])->assertNotFound();
        $this->post('/admin/program.php', ['ubah_status_diskon' => $discountId])->assertNotFound();

        $this->assertSame($before, (int) DB::table('program_prices')->where('id', $price->id)->value('harga'));
        $this->assertSame(1, (int) DB::table('program_discounts')->where('id', $discountId)->value('aktif'));
    }

    public function test_enabled_gate_validates_and_performs_all_three_operations(): void
    {
        config(['portal.finance_pilot' => true, 'admin_program.writes_enabled' => true]);
        $admin = $this->account('admin');
        $price = DB::table('program_prices')->first();
        $this->assertNotNull($price, 'Disposable test DB must contain legacy program_prices seed rows.');

        $this->actingAs($admin)->post('/admin/program.php', [
            'simpan_program' => '1', 'id' => $price->id, 'harga' => 123456,
            'durasi_label' => 'Synthetic duration', 'min_peserta' => 0,
        ])->assertRedirect(route('portal.admin.program'));
        $this->assertDatabaseHas('program_prices', [
            'id' => $price->id, 'harga' => 123456,
            'durasi_label' => 'Synthetic duration', 'min_peserta' => 1,
        ]);

        $code = 'SYN'.strtoupper(bin2hex(random_bytes(5)));
        $this->post('/admin/program.php', [
            'tambah_diskon' => '1', 'kode' => strtolower($code), 'nama' => 'Synthetic discount',
            'tipe' => 'persen', 'nilai' => 25, 'program' => 'offline', 'metode' => 'Privat',
            'mulai' => null, 'berakhir' => null, 'batas_penggunaan' => 2,
        ])->assertRedirect(route('portal.admin.program'));
        $discount = DB::table('program_discounts')->where('kode', $code)->first();
        $this->assertNotNull($discount);
        $this->assertSame(25, (int)$discount->nilai);

        $this->post('/admin/program.php', [
            'tambah_diskon' => '1', 'kode' => 'SYN'.strtoupper(bin2hex(random_bytes(5))),
            'nama' => 'Invalid percent', 'tipe' => 'persen', 'nilai' => 101, 'program' => 'semua',
        ])->assertSessionHasErrors('nilai');

        $this->post('/admin/program.php', ['ubah_status_diskon' => $discount->id])
            ->assertRedirect(route('portal.admin.program'));
        $this->assertSame(0, (int)DB::table('program_discounts')->where('id', $discount->id)->value('aktif'));
    }

    public function test_each_write_gate_is_required_and_non_admin_is_denied(): void
    {
        $admin = $this->account('admin');
        $user = $this->account('user');
        $price = DB::table('program_prices')->first();
        $this->assertNotNull($price);

        config(['portal.finance_pilot' => true, 'admin_program.writes_enabled' => true]);
        $payload = ['simpan_program'=>'1', 'id'=>$price->id, 'harga'=>12345, 'min_peserta'=>1];

        $this->actingAs($user)->post('/admin/program.php', $payload)->assertForbidden();

        $this->actingAs($admin);
        config(['portal.finance_pilot' => true, 'admin_program.writes_enabled' => false]);
        $this->post('/admin/program.php', $payload)->assertNotFound();

        config(['portal.finance_pilot' => false, 'admin_program.writes_enabled' => true]);
        $this->post('/admin/program.php', $payload)->assertNotFound();
        $this->assertNotSame(12345, (int)DB::table('program_prices')->where('id',$price->id)->value('harga'));
    }

    public function test_discount_limit_zero_clamps_to_one_and_dates_are_ordered(): void
    {
        config(['portal.finance_pilot' => true, 'admin_program.writes_enabled' => true]);
        $admin = $this->account('admin');
        $code = 'SYN'.strtoupper(bin2hex(random_bytes(5)));

        $this->actingAs($admin)->post('/admin/program.php', [
            'tambah_diskon'=>'1', 'kode'=>$code, 'nama'=>'Synthetic limit',
            'tipe'=>'nominal', 'nilai'=>1000, 'program'=>'semua',
            'batas_penggunaan'=>0,
        ])->assertRedirect(route('portal.admin.program'));
        $this->assertSame(1, (int)DB::table('program_discounts')->where('kode',$code)->value('batas_penggunaan'));

        $invalidCode = 'SYN'.strtoupper(bin2hex(random_bytes(5)));
        $this->post('/admin/program.php', [
            'tambah_diskon'=>'1', 'kode'=>$invalidCode, 'nama'=>'Synthetic dates',
            'tipe'=>'nominal', 'nilai'=>1000, 'program'=>'semua',
            'mulai'=>'2026-04-10T12:00', 'berakhir'=>'2026-04-09T12:00',
        ])->assertSessionHasErrors('berakhir');
        $this->assertDatabaseMissing('program_discounts', ['kode'=>$invalidCode]);

        $price = DB::table('program_prices')->first();
        $this->post('/admin/program.php', [
            'simpan_program'=>'1', 'id'=>$price->id, 'harga'=>2147483648, 'min_peserta'=>1,
        ])->assertSessionHasErrors('harga');
    }

}
