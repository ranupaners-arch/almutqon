<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AccountSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('almutqon_migration_test', DB::connection()->getDatabaseName());
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) DB::rollBack();
        parent::tearDown();
    }

    private function account(string $role): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Synthetic security user',
            'email' => bin2hex(random_bytes(8)).'@example.test',
            'password' => password_hash('test-password-123', PASSWORD_DEFAULT),
            'peran' => $role, 'aktif' => 1,
            'staff_id' => $role === 'user' ? null : '9890'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
        ]);
        return User::query()->findOrFail($id);
    }

    public function test_settings_theme_and_password_forms_use_local_laravel_routes(): void
    {
        $user = $this->account('user');
        $this->actingAs($user)->get('/portal/pengaturan')->assertOk()
            ->assertSee('Pilih mode tampilan')->assertSee(route('portal.profile'))
            ->assertSee(route('portal.password'));
        $this->get('/portal/ganti-password')->assertOk()
            ->assertSee('name="password_lama"', false)
            ->assertSee('name="konfirmasi_password"', false)
            ->assertSee(route('portal.password.update'));

        $this->post('/portal/pengaturan/tema', ['theme' => 'dark'])
            ->assertOk()->assertJson(['success' => true, 'theme' => 'dark']);
        $this->assertSame('dark', DB::table('users')->where('id', $user->id)->value('theme'));

        $this->post('/portal/ganti-password', [
            'password_lama' => 'test-password-123',
            'password_baru' => 'replacement-456',
            'konfirmasi_password' => 'replacement-456',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue(password_verify('replacement-456', (string) $user->fresh()->password));
        $saved = $user->fresh()->password;
        $this->post('/portal/ganti-password', [
            'password_lama' => 'wrong',
            'password_baru' => 'another-123',
            'konfirmasi_password' => 'another-123',
        ])->assertSessionHasErrors('password_lama');
        $this->assertSame($saved, $user->fresh()->password);
        foreach (['password_lama','password_baru','konfirmasi_password'] as $field) {
            $this->assertNull(session()->getOldInput($field));
        }
    }

    public function test_legacy_links_and_role_boundaries(): void
    {
        $this->get('/pages/akun/ganti-password.php')->assertRedirect(route('login'));
        $this->actingAs($this->account('user'));
        $this->get('/pages/akun/profil.php')->assertOk()->assertSee('Profil Saya');
        $this->get('/pages/akun/pengaturan.php')->assertOk()->assertSee('data-theme-opt="system"',false);
        $this->get('/pages/akun/ganti-password.php')->assertOk()->assertSee('Simpan Password');
        $this->get('/admin/ganti-password.php')->assertForbidden();
        $this->get('/pengajar/ganti-password.php')->assertForbidden();
        $this->postJson('/portal/pengaturan/tema', ['theme'=>'invalid'])->assertUnprocessable();
        $this->get('/')->assertOk()->assertSee(route('portal.password'))->assertSee(route('portal.settings'));
    }

    public function test_staff_password_change_is_blocked_when_verif_sync_gate_is_off(): void
    {
        config(['verif_staff.enabled' => false]);
        $staff = $this->account('pengajar');
        $oldHash = $staff->password;
        $this->actingAs($staff)->get('/portal/ganti-password')->assertOk()
            ->assertSee('name="password_konfirmasi"', false);
        $this->post('/portal/ganti-password', [
            'password_lama' => 'test-password-123',
            'password_baru' => 'replacement-456',
            'password_konfirmasi' => 'replacement-456',
        ])->assertSessionHasErrors('password_baru');
        $this->assertSame($oldHash, $staff->fresh()->password);
    }
}
