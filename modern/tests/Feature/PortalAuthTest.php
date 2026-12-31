<?php
namespace Tests\Feature;

use App\Models\User;
use App\Domain\Identity\GoogleOAuthIdentity;
use App\Domain\Identity\SocialiteGoogleOAuthProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use App\Domain\Identity\GoogleOAuthProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ParticipantReset;

final class PortalAuthTest extends TestCase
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
    private function account(string $role, int $active = 1): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Pilot account',
            'email' => bin2hex(random_bytes(8)).'@example.test',
            'password' => password_hash('test-password-123', PASSWORD_DEFAULT),
            'peran' => $role,
            'aktif' => $active,
            'staff_id' => $role === 'user' ? null : '9890'.str_pad((string)random_int(1,999999),6,'0',STR_PAD_LEFT),
        ]);
        return User::query()->findOrFail($id);
    }
    public function test_guest_denied_and_student_role_isolated(): void
    {
        $this->get('/portal')->assertRedirect(route('login'));
        $student = $this->account('user');
        $this->post('/login', ['identity' => $student->email, 'password' => 'test-password-123'])->assertRedirect(route('portal'));
        $this->assertAuthenticatedAs($student);
        $this->get('/portal')->assertOk();
        $this->get('/portal/peserta')->assertOk();
        $this->get('/portal/pengajar')->assertForbidden();
        $this->get('/portal/direktur')->assertForbidden();
        $this->get('/portal/admin')->assertForbidden();
        $this->assertSame($student->password, $student->fresh()->password);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
    public function test_teacher_staff_id_and_revocation(): void
    {
        $teacher = $this->account('pengajar');
        $this->post('/login', ['identity' => $teacher->staff_id, 'password' => 'test-password-123'])->assertRedirect(route('portal'));
        $this->get('/portal/pengajar')->assertOk();
        $this->get('/portal/peserta')->assertForbidden();
        $this->get('/portal/direktur')->assertForbidden();
        DB::table('users')->where('id', $teacher->id)->update(['aktif' => 0]);
        $this->get('/portal/pengajar')->assertForbidden();
        $this->assertGuest();
    }
    public function test_inactive_and_wrong_password_rejected(): void
    {
        $inactive = $this->account('user', 0);
        $this->post('/login', ['identity' => $inactive->email, 'password' => 'test-password-123'])->assertSessionHasErrors('identity');
        $this->assertGuest();
        $student = $this->account('user');
        $this->post('/login', ['identity' => $student->email, 'password' => 'wrong'])->assertSessionHasErrors('identity');
        $this->assertGuest();
    }
    public function test_director_and_admin_distinct(): void
    {
        $this->actingAs($this->account('direktur'))->get('/portal')->assertOk()->assertSee(route('portal.director'));
        $this->get('/portal/direktur')->assertOk()->assertSee('Ringkasan pendaftaran')
            ->assertSee(route('portal.teacher'))->assertViewHas('summary', fn ($s) =>
                (int) $s->paid === DB::table('pendaftar')->where('status_pembayaran', 'lunas')->count()
            );
        $this->get('/portal/admin')->assertForbidden();
        $this->actingAs($this->account('admin'))->get('/portal/admin')->assertOk();
        $this->get('/portal/direktur')->assertForbidden();
    }

    public function test_guest_registration_and_legacy_record_protection(): void
    {
        $this->get('/login')->assertSee(route('register'));
        $this->get('/register')->assertOk()->assertSee('name="password"', false);
        $email = bin2hex(random_bytes(8)).'@example.test';
        $input = ['name'=>'Student', 'email'=>$email, 'password'=>'test-password-123'];
        $this->post('/register', ['password'=>'short'] + $input)->assertSessionHasErrors('password');
        DB::table('pendaftar')->insert([
            'user_email'=>'old-'.$email, 'program'=>'online', 'nama'=>'Old', 'whatsapp'=>'0',
        ]);
        $this->post('/register', ['email'=>'old-'.$email] + $input)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/register', $input + ['peran'=>'direktur'])->assertRedirect(route('portal'));
        $user = User::where('email', $email)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->peran);
        $this->assertNotEmpty($user->member_id);
        $this->assertTrue(password_verify($input['password'], $user->password));
        $this->get('/portal/peserta')->assertOk();
        $this->post('/logout');
        $this->post('/register', $input)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_student_calendar_limits_agenda_to_global_and_paid_programs(): void
    {
        $student=$this->account('user');
        DB::table('pendaftar')->insert([
            'user_id'=>$student->id,'user_email'=>$student->email,'program'=>'offline','nama'=>'Calendar Pilot',
            'whatsapp'=>'0','status_pembayaran'=>'lunas',
        ]);
        DB::table('agenda')->insert([
            ['judul'=>'Calendar global pilot','tanggal'=>DB::raw('CURRENT_DATE + 1'),'cakupan'=>'global'],
            ['judul'=>'Calendar offline pilot','tanggal'=>DB::raw('CURRENT_DATE + 2'),'cakupan'=>'offline'],
            ['judul'=>'Calendar online hidden pilot','tanggal'=>DB::raw('CURRENT_DATE + 3'),'cakupan'=>'online'],
        ]);
        $this->actingAs($student)->get('/portal/peserta/kalender')->assertOk()
            ->assertSeeInOrder(['Calendar global pilot','Calendar offline pilot'])
            ->assertSee('id="kalPrev"',false)->assertSee('id="kalNext"',false)->assertSee('id="kalGrid"',false)
            ->assertDontSee('Calendar online hidden pilot');
        $this->get('/portal/peserta')->assertOk()->assertSee(route('portal.student.calendar'));
        $this->actingAs($this->account('pengajar'))->get('/portal/peserta/kalender')->assertForbidden();
    }

    public function test_staff_performance_is_director_only_and_cannot_revoke_self(): void
    {
        $director=$this->account('direktur');
        $teacher=$this->account('pengajar');
        $this->actingAs($director)->get('/portal/direktur/sdm')->assertOk()
            ->assertSee('SDM & Kinerja')->assertSee($teacher->name);
        $this->actingAs($teacher)->get('/portal/direktur/sdm')->assertForbidden();
        $this->post('/portal/direktur/sdm',['toggle_aktif'=>$teacher->id])->assertForbidden();
        $this->actingAs($director)->post('/portal/direktur/sdm',['toggle_aktif'=>$director->id])
            ->assertRedirect()->assertSessionHasErrors('toggle_aktif');
        $this->assertSame(1,(int)$director->fresh()->aktif);
        $this->post('/portal/direktur/sdm',['toggle_aktif'=>$teacher->id])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0,(int)$teacher->fresh()->aktif);
        $this->get('/portal/direktur/sdm')->assertOk()->assertSee('Dicabut');
    }

    public function test_mentoring_is_visible_to_staff_but_director_only_to_change(): void
    {
        $teacher=$this->account('pengajar');
        $director=$this->account('direktur');
        $student=$this->account('user');
        $participant=DB::table('pendaftar')->insertGetId([
            'user_id'=>$student->id,'user_email'=>$student->email,'program'=>'online','nama'=>'Paid mentoring pilot',
            'whatsapp'=>'0','status_pembayaran'=>'lunas',
        ]);
        $input=['tunjuk_wali'=>'1','pengajar_id'=>$teacher->id,'tipe'=>'privat','pendaftar_id'=>$participant];
        $this->actingAs($teacher)->get('/portal/pengajar/perwalian')->assertOk()->assertSee('Daftar perwalian')->assertDontSee('Tunjuk wali');
        $this->post('/portal/pengajar/perwalian',$input)->assertForbidden();
        $this->actingAs($director)->get('/portal/pengajar/perwalian')->assertOk()->assertSee('Tunjuk wali');
        $this->post('/portal/pengajar/perwalian',$input)->assertRedirect()->assertSessionHas('success');
        $privateId=DB::table('perwalian')->where('pengajar_id',$teacher->id)->where('pendaftar_id',$participant)->value('id');
        $this->assertNotNull($privateId);
        $this->post('/portal/pengajar/perwalian',$input)->assertSessionHasErrors('tunjuk_wali');
        $this->post('/portal/pengajar/perwalian',['tunjuk_wali'=>'1','pengajar_id'=>$teacher->id,'tipe'=>'kelompok','program'=>'online'])
            ->assertRedirect()->assertSessionHas('success');
        $groupId=DB::table('perwalian')->where('pengajar_id',$teacher->id)->where('tipe','kelompok')->value('id');
        $this->assertNotNull($groupId);
        $this->post('/portal/pengajar/perwalian',['cabut_wali'=>$privateId])->assertRedirect()->assertSessionHas('success');
        $this->assertFalse(DB::table('perwalian')->where('id',$privateId)->exists());
        $this->actingAs($student)->get('/portal/pengajar/perwalian')->assertForbidden();
    }

    public function test_admin_agenda_management_preserves_admin_only_writes(): void
    {
        $admin=$this->account('admin');
        $this->actingAs($admin)->get('/portal/admin/agenda')->assertOk()
            ->assertSee('Tambah agenda')->assertSee('Daftar agenda');
        $input=['tambah_agenda'=>'1','judul'=>'Synthetic admin agenda','deskripsi'=>'Synthetic test only',
            'tanggal'=>date('Y-m-d',strtotime('+3 days')),'jam_mulai'=>'09:00','jam_selesai'=>'10:00',
            'lokasi'=>'Test room','cakupan'=>'online'];
        $this->post('/portal/admin/agenda',$input)->assertRedirect(route('portal.admin.agenda'))->assertSessionHas('success');
        $id=DB::table('agenda')->where('judul','Synthetic admin agenda')->value('id');
        $this->assertNotNull($id);
        $this->assertSame('online',DB::table('agenda')->where('id',$id)->value('cakupan'));
        $this->actingAs($this->account('pengajar'))->get('/portal/admin/agenda')->assertForbidden();
        $this->post('/portal/admin/agenda',['hapus_agenda'=>$id])->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/agenda',['hapus_agenda'=>$id])
            ->assertRedirect(route('portal.admin.agenda'))->assertSessionHas('success');
        $this->assertFalse(DB::table('agenda')->where('id',$id)->exists());
        $this->actingAs($admin)->post('/portal/admin/agenda',['tambah_agenda'=>'1','judul'=>'Bad scope',
            'tanggal'=>date('Y-m-d'),'cakupan'=>'secret'])->assertSessionHasErrors('cakupan');
    }

    public function test_teacher_agenda_shows_upcoming_events_across_programs(): void
    {
        DB::table('agenda')->insert([
            ['judul'=>'Pilot past', 'tanggal'=>DB::raw('CURRENT_DATE - 1'), 'cakupan'=>'global'],
            ['judul'=>'Pilot later', 'tanggal'=>DB::raw('CURRENT_DATE + 1'), 'cakupan'=>'online'],
            ['judul'=>'Pilot today', 'tanggal'=>DB::raw('CURRENT_DATE'), 'cakupan'=>'offline'],
        ]);
        $this->actingAs($this->account('pengajar'))->get('/portal/pengajar')
            ->assertOk()->assertSee(route('portal.agenda'));
        $this->get('/portal/pengajar/agenda')->assertOk()
            ->assertSeeInOrder(['Pilot today', 'Pilot later'])->assertDontSee('Pilot past');
        $this->actingAs($this->account('user'))->get('/portal/pengajar/agenda')->assertForbidden();
    }

    public function test_profile_updates_name_avatar_and_email_with_legacy_password_rules(): void
    {
        $user=$this->account('user');
        $other=$this->account('user');
        $root=sys_get_temp_dir().'/almutqon-avatar-'.bin2hex(random_bytes(8));
        config(['portal.avatar_root'=>$root]);
        try{
            $this->actingAs($user)->get('/portal/profil')->assertOk()->assertSee('Email Akun')->assertSee('Profil Saya')->assertSee('password_saat_ini');
            $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+nm4sAAAAASUVORK5CYII=');
            $this->post('/portal/profil',['name'=>'Updated Pilot','avatar'=>UploadedFile::fake()->createWithContent('avatar.png',$png)])
                ->assertRedirect()->assertSessionHas('success');
            $this->assertSame('Updated Pilot',$user->fresh()->name);
            $avatar=$user->fresh()->avatar;
            $this->assertStringStartsWith('assets/avatars/avt_',$avatar);
            $this->assertFileExists($root.'/'.basename($avatar));
            $this->post('/portal/profil/email',['email'=>$other->email,'password_saat_ini'=>'wrong'])
                ->assertSessionHasErrors('password_saat_ini');
            $this->post('/portal/profil/email',['email'=>$other->email,'password_saat_ini'=>'test-password-123'])
                ->assertSessionHasErrors('email');
            $newEmail='updated-'.bin2hex(random_bytes(6)).'@example.test';
            $this->post('/portal/profil/email',['email'=>$newEmail,'password_saat_ini'=>'test-password-123'])
                ->assertRedirect()->assertSessionHas('success');
            $this->assertSame($newEmail,$user->fresh()->email);
            $this->get('/portal/profil')->assertOk()->assertSee($newEmail);
            $google=$this->account('user');
            DB::table('users')->where('id',$google->id)->update(['password'=>null,'google_id'=>'synthetic-google-'.bin2hex(random_bytes(4))]);
            $this->actingAs($google->fresh())->post('/portal/profil/email',['email'=>'google-'.bin2hex(random_bytes(5)).'@example.test'])
                ->assertRedirect()->assertSessionHas('success');
            $this->post('/portal/profil',['name'=>'Invalid','avatar'=>UploadedFile::fake()->create('bad.txt',1,'text/plain')])
                ->assertSessionHasErrors('avatar');
        }finally{
            foreach(glob($root.'/*')?:[] as $file)unlink($file);
            if(is_dir($root))rmdir($root);
        }
    }

    public function test_participant_recovery_uses_one_time_links_and_skips_staff(): void
    {
        Notification::fake();
        config(['recovery.enabled'=>false]);
        $this->get('/auth/lupa-password.php')->assertNotFound();
        config(['recovery.enabled'=>true]);
        $user = $this->account('user');
        $staff = $this->account('pengajar');
        $this->get('/login')->assertSee(route('recovery.request'));
        $this->get('/auth/lupa-password.php')->assertOk();
        $this->post('/auth/lupa-password.php', ['email'=>$staff->email])->assertSessionHas('status');
        Notification::assertNothingSent();
        $this->post('/auth/lupa-password.php', ['email'=>$user->email])->assertSessionHas('status');
        $token = DB::table('password_resets')->where('email', $user->email)->value('token');
        $this->assertNotEmpty($token);
        Notification::assertSentOnDemand(ParticipantReset::class, fn ($notice, $channels, $recipient) =>
            $recipient->routes['mail'] === $user->email && str_ends_with($notice->url, '?token='.$token));
        $this->get('/auth/reset-password.php?token='.$token)->assertOk()->assertSee($token);
        $input = ['token'=>$token, 'password'=>'replacement-123', 'password_confirmation'=>'replacement-123'];
        $this->post('/auth/reset-password.php', $input)->assertRedirect(route('login'));
        $this->assertTrue(password_verify($input['password'], $user->fresh()->password));
        $this->post('/auth/reset-password.php', $input)->assertSessionHasErrors('token');
    }
    public function test_socialite_google_driver_initializes_offline_with_fake_config(): void
    {
        config([
            'integrations.google_oauth.enabled'=>true,
            'services.google'=>[
                'client_id'=>'synthetic-client-id',
                'client_secret'=>'synthetic-client-secret',
                'redirect'=>'http://almutqon.test/auth/google/callback',
            ],
        ]);
        $driver=Socialite::driver('google');
        $this->assertInstanceOf(GoogleProvider::class,$driver);
        $this->assertSame('synthetic-client-id',config('services.google.client_id'));
    }

    private function fakeGoogleProvider(GoogleOAuthIdentity $identity): void
    {
        $this->app->instance(GoogleOAuthProvider::class, new class($identity) implements GoogleOAuthProvider {
            public function __construct(private GoogleOAuthIdentity $identity) {}
            public function redirect(): RedirectResponse
            {
                return redirect()->away('https://oauth.test/authorize');
            }
            public function user(): GoogleOAuthIdentity
            {
                return $this->identity;
            }
        });
    }

    public function test_google_oauth_routes_are_disabled_by_default(): void
    {
        $this->assertFalse(config('integrations.google_oauth.enabled'));
        $this->get('/auth/google')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
        $this->get('/login')->assertDontSee('Masuk dengan Google');
    }

    public function test_verified_google_identity_creates_only_a_student_account_using_fake_provider(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('google-subject-100', 'new-google@example.test', true, 'Google Student'));
        $this->get('/auth/google')->assertRedirect('https://oauth.test/authorize');
        $this->get('/auth/google/callback')->assertRedirect(route('portal'));
        $user=User::where('google_id','google-subject-100')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user',$user->peran);
        $this->assertSame(1,(int)$user->aktif);
        $this->assertNotEmpty($user->member_id);
        $this->assertNull($user->password);
    }

    public function test_google_email_match_does_not_link_existing_account(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);
        $existing=$this->account('user');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('google-new-subject', $existing->email, true, 'Matched User'));
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('identity');
        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);
        $this->assertNotNull($existing->fresh()->password);
    }

    public function test_unverified_google_email_and_inactive_linked_account_are_denied(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('unverified-subject', 'unverified@example.test', false, 'Unverified'));
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('identity');
        $this->assertGuest();
        $inactive=$this->account('user',0);
        DB::table('users')->where('id',$inactive->id)->update(['google_id'=>'inactive-subject']);
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('inactive-subject', $inactive->email, true, 'Inactive'));
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('identity');
        $this->assertGuest();
    }

    public function test_google_link_requires_recent_password_and_explicit_choice(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);$user=$this->account('user');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('google-link-subject',$user->email,true,'Pilot User'));
        $this->actingAs($user)->get('/portal/profil')->assertOk()->assertSee(route('portal.google.link.confirm'),false)->assertDontSee(route('portal.google.link.start'),false);
        $this->post('/portal/profil/google/verifikasi',['password'=>'wrong-password'])->assertSessionHasErrors('password');
        $this->assertNull($user->fresh()->google_id);
        $this->post('/portal/profil/google/verifikasi',['password'=>'test-password-123'])->assertRedirect()->assertSessionHas('success');
        $this->get('/portal/profil')->assertOk()->assertSee(route('portal.google.link.start'),false);
        $this->post('/portal/profil/google/hubungkan')->assertRedirect('https://oauth.test/authorize');
        $this->get('/auth/google/callback')->assertRedirect(route('portal.profile'))->assertSessionHas('success');
        $this->assertAuthenticatedAs($user->fresh());$this->assertSame('google-link-subject',$user->fresh()->google_id);
    }
    public function test_google_link_rejects_unverified_mismatched_and_already_owned_identities(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);$user=$this->account('user');$other=$this->account('user');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('mismatch-subject',$other->email,true,'Other'));
        $this->actingAs($user)->post('/portal/profil/google/verifikasi',['password'=>'test-password-123']);
        $this->post('/portal/profil/google/hubungkan')->assertRedirect('https://oauth.test/authorize');
        $this->get('/auth/google/callback')->assertSessionHasErrors('identity');$this->assertNull($user->fresh()->google_id);
        $this->post('/portal/profil/google/verifikasi',['password'=>'test-password-123']);$this->post('/portal/profil/google/hubungkan');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('unverified-link-subject',$user->email,false,'User'));
        $this->get('/auth/google/callback')->assertSessionHasErrors('identity');
        $this->post('/portal/profil/google/verifikasi',['password'=>'test-password-123']);$this->post('/portal/profil/google/hubungkan');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity(str_repeat('s',151),$user->email,true,'User'));
        $this->get('/auth/google/callback')->assertSessionHasErrors('identity');
        DB::table('users')->where('id',$other->id)->update(['google_id'=>'already-owned-subject']);
        $this->post('/portal/profil/google/verifikasi',['password'=>'test-password-123']);$this->post('/portal/profil/google/hubungkan');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('already-owned-subject',$user->email,true,'User'));
        $this->get('/auth/google/callback')->assertSessionHasErrors('identity');
        $this->assertNull($user->fresh()->google_id);$this->assertSame('already-owned-subject',$other->fresh()->google_id);
    }
    public function test_google_callback_does_not_switch_an_authenticated_account_without_link_consent(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);$user=$this->account('user');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('unrequested-subject','new@example.test',true,'New'));
        $this->actingAs($user)->get('/auth/google/callback')->assertRedirect(route('portal.profile'))->assertSessionHasErrors('identity');
        $this->assertAuthenticatedAs($user);$this->assertDatabaseMissing('users',['google_id'=>'unrequested-subject']);
    }

    public function test_google_link_expires_password_confirmation_and_rechecks_account_activity(): void
    {
        config(['integrations.google_oauth.enabled'=>true]);$user=$this->account('user');
        $this->fakeGoogleProvider(new GoogleOAuthIdentity('inactive-at-callback',$user->email,true,'Pilot User'));
        $this->actingAs($user)->withSession(['google_link_confirmed'=>[
            'user_id'=>$user->id,'email'=>$user->email,'confirmed_at'=>now()->subMinutes(6)->timestamp,
        ]])->post('/portal/profil/google/hubungkan')->assertSessionHasErrors('password');
        $this->post('/portal/profil/google/verifikasi',['password'=>'test-password-123']);
        $this->post('/portal/profil/google/hubungkan')->assertRedirect('https://oauth.test/authorize');
        DB::table('users')->where('id',$user->id)->update(['aktif'=>0]);
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('identity');
        $this->assertGuest();$this->assertNull($user->fresh()->google_id);
    }

}
