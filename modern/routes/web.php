<?php
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PublicContentController;
use App\Http\Controllers\ManualFinanceController;
use App\Http\Controllers\GoogleOAuthController;
use App\Domain\Identity\GoogleOAuthProvider;
use App\Domain\Identity\SocialiteGoogleOAuthProvider;
use App\Http\Controllers\FinancePortalController;
use App\Http\Controllers\AdminAcademicController;
use App\Http\Controllers\AdminExportController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AcademicFilesController;
use App\Http\Controllers\TeacherWorkController;
use App\Http\Controllers\PortalDashboardController;
use App\Http\Controllers\AccountProfileController;
use App\Http\Middleware\ActiveRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

app()->bind(GoogleOAuthProvider::class, SocialiteGoogleOAuthProvider::class);

Route::view('/','public.home')->name('home');
Route::get('/tentang', fn () => view('public.legacy.tentang'))->name('about');
Route::get('/pages/tentang/index.php', fn () => view('public.legacy.tentang'))->name('legacy.about');
Route::get('/program/{program}', fn (string $program) => view('public.legacy.'.$program))->whereIn('program',['offline','online','dauroh'])->name('program.show');
Route::get('/pages/program/{program}.php', fn (string $program) => view('public.legacy.'.$program))->whereIn('program',['offline','online','dauroh'])->name('legacy.program.show');
Route::get('/artikel',[PublicContentController::class,'articles'])->name('articles.index');
Route::get('/pages/artikel/index.php',[PublicContentController::class,'articles'])->name('legacy.articles.index');
Route::view('/faq', 'public.legacy.faq')->name('info.faq');
Route::view('/pages/info/faq.php', 'public.legacy.faq')->name('legacy.info.faq');
Route::view('/kebijakan-privasi', 'public.legacy.kebijakan-privasi')->name('info.privacy');
Route::view('/pages/info/kebijakan-privasi.php', 'public.legacy.kebijakan-privasi')->name('legacy.info.privacy');
Route::view('/syarat-ketentuan', 'public.legacy.syarat-ketentuan')->name('info.terms');
Route::view('/pages/info/syarat-ketentuan.php', 'public.legacy.syarat-ketentuan')->name('legacy.info.terms');
Route::get('/artikel/{id}',[PublicContentController::class,'article'])->whereNumber('id')->name('articles.show');
Route::get('/pages/artikel/detail.php',[PublicContentController::class,'legacyArticle'])->name('legacy.articles.show');
Route::get('/donasi',[ManualFinanceController::class,'donationForm'])->name('donations.create');
Route::post('/donasi',[ManualFinanceController::class,'storeDonation'])->middleware('throttle:8,1')->name('donations.store');
Route::get('/donasi/instruksi',[ManualFinanceController::class,'donationInstructions'])->name('donations.instructions');
Route::get('/login', fn () => view('auth.login'))->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
Route::middleware('guest')->group(function (): void {
    Route::middleware('throttle:12,1,recovery')->group(function (): void {
        Route::get('/auth/lupa-password.php', function () {
            abort_unless(config('recovery.enabled'), 404);
            return view('auth.recovery', ['reset'=>false]);
        })->name('recovery.request');
        Route::post('/auth/lupa-password.php', [\App\Http\Controllers\RecoveryController::class, 'requestLink']);
        Route::get('/auth/reset-password.php', function (Request $request) {
            abort_unless(config('recovery.enabled'), 404);
            return response()->view('auth.recovery', ['reset'=>true, 'token'=>is_string($request->query('token')) ? $request->query('token') : ''])
                ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        })->name('recovery.reset');
        Route::post('/auth/reset-password.php', [\App\Http\Controllers\RecoveryController::class, 'reset']);
    });
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', \App\Http\Controllers\RegisterController::class)->middleware('throttle:5,1');
    Route::get('/auth/google', [GoogleOAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('auth.google.redirect');
});
Route::get('/auth/google/callback', [GoogleOAuthController::class, 'callback'])->middleware('throttle:10,1')->name('auth.google.callback');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', ActiveRole::class])->group(function (): void {
    Route::get('/portal', fn (Request $request) => view('portal.home', ['account' => $request->user()]))->name('portal');
    Route::get('/pages/akun/profil.php',[AccountProfileController::class,'show']);
    Route::get('/pages/akun/pengaturan.php',[\App\Http\Controllers\AccountSecurityController::class,'settings']);
    Route::get('/pages/akun/ganti-password.php',[\App\Http\Controllers\AccountSecurityController::class,'password']);
    Route::get('/admin/ganti-password.php',[\App\Http\Controllers\AccountSecurityController::class,'password'])->middleware(ActiveRole::class.':admin');
    Route::get('/pengajar/ganti-password.php',[\App\Http\Controllers\AccountSecurityController::class,'password'])->middleware(ActiveRole::class.':'.implode(',', User::STAFF_ROLES));
    Route::get('/portal/pengaturan',[\App\Http\Controllers\AccountSecurityController::class,'settings'])->name('portal.settings');
    Route::post('/portal/pengaturan/tema',[\App\Http\Controllers\AccountSecurityController::class,'updateTheme'])->name('portal.settings.theme');
    Route::get('/portal/ganti-password',[\App\Http\Controllers\AccountSecurityController::class,'password'])->name('portal.password');
    Route::post('/portal/ganti-password',[\App\Http\Controllers\AccountSecurityController::class,'password'])->middleware('throttle:6,1')->name('portal.password.update');
    Route::get('/portal/profil',[AccountProfileController::class,'show'])->name('portal.profile');
    Route::post('/portal/profil/google/verifikasi',[GoogleOAuthController::class,'confirmLinkPassword'])->middleware(ActiveRole::class.':user')->middleware('throttle:6,1')->name('portal.google.link.confirm');
    Route::post('/portal/profil/google/hubungkan',[GoogleOAuthController::class,'startLink'])->middleware(ActiveRole::class.':user')->middleware('throttle:6,1')->name('portal.google.link.start');
    Route::post('/portal/profil',[AccountProfileController::class,'update'])->name('portal.profile.update');
    Route::post('/portal/profil/email',[AccountProfileController::class,'updateEmail'])->name('portal.profile.email');
    Route::get('/portal/peserta/kalender', [PortalDashboardController::class, 'studentCalendar'])
        ->middleware(ActiveRole::class.':user')->name('portal.student.calendar');
    Route::get('/portal/peserta/pendaftaran',[ManualFinanceController::class,'myEnrollments'])->middleware(ActiveRole::class.':user')->name('portal.enrollments');
    Route::get('/portal/peserta/pendaftaran/{reference}',[ManualFinanceController::class,'paymentStatus'])->middleware(ActiveRole::class.':user')->name('portal.enrollment.status');
    Route::get('/pages/bayar/tunggu.php',[ManualFinanceController::class,'legacyPaymentStatus'])->middleware(ActiveRole::class.':user')->name('legacy.payment.status');
    Route::get('/portal/peserta', [PortalDashboardController::class, 'student'])
        ->middleware(ActiveRole::class.':user')->name('portal.student');
    Route::get('/portal/pengajar', [PortalDashboardController::class, 'teacher'])
        ->middleware(ActiveRole::class.':'.implode(',', User::STAFF_ROLES))->name('portal.teacher');
    Route::get('/portal/direktur', [PortalDashboardController::class, 'director'])
        ->middleware(ActiveRole::class.':direktur')->name('portal.director');
    Route::middleware(ActiveRole::class.':direktur')->group(function():void {
        Route::get('/portal/direktur/sdm',[PortalDashboardController::class,'staffPerformance'])->name('portal.staff-performance');
        Route::post('/portal/direktur/sdm',[PortalDashboardController::class,'staffPerformance']);
    });
    Route::get('/admin/index.php', function () {
        $summary = \Illuminate\Support\Facades\DB::table('pendaftar')->selectRaw("
            COUNT(*) AS total_pendaftar,
            SUM(CASE WHEN status = 'baru' THEN 1 ELSE 0 END) AS belum_dihubungi,
            SUM(CASE WHEN status_pembayaran = 'pending' THEN 1 ELSE 0 END) AS pembayaran_pending,
            SUM(CASE WHEN status_pembayaran = 'belum' THEN 1 ELSE 0 END) AS belum_bayar,
            SUM(CASE WHEN status_pembayaran = 'lunas' THEN 1 ELSE 0 END) AS pembayaran_lunas,
            COALESCE(SUM(CASE WHEN status_pembayaran = 'lunas' THEN biaya ELSE 0 END), 0) AS pemasukan
        ")->first();

        $pendingTasks = \Illuminate\Support\Facades\DB::table('jurnal_peserta')
            ->where('status_review', 'pending')->where(fn ($q) => $q->whereNull('nilai')->orWhere('nilai', ''))
            ->whereNull('dinilai_pada')->count();
        $upcomingAgenda = \Illuminate\Support\Facades\DB::table('agenda')
            ->where('tanggal', '>=', \Illuminate\Support\Facades\DB::raw('CURRENT_DATE'))->count();

        $programs = [
            'offline' => ['label'=>'Offline', 'pendaftar'=>0, 'lunas'=>0, 'pemasukan'=>0],
            'online' => ['label'=>'Online', 'pendaftar'=>0, 'lunas'=>0, 'pemasukan'=>0],
            'dauroh' => ['label'=>'Dauroh', 'pendaftar'=>0, 'lunas'=>0, 'pemasukan'=>0],
        ];
        $programRows = \Illuminate\Support\Facades\DB::table('pendaftar')
            ->selectRaw("program, COUNT(*) AS pendaftar,
                SUM(CASE WHEN status_pembayaran = 'lunas' THEN 1 ELSE 0 END) AS lunas,
                COALESCE(SUM(CASE WHEN status_pembayaran = 'lunas' THEN biaya ELSE 0 END), 0) AS pemasukan")
            ->groupBy('program')->get();
        foreach ($programRows as $row) {
            if (isset($programs[$row->program])) {
                $programs[$row->program] = [
                    'label'=>$programs[$row->program]['label'], 'pendaftar'=>(int)$row->pendaftar,
                    'lunas'=>(int)$row->lunas, 'pemasukan'=>(int)$row->pemasukan,
                ];
            }
        }

        $paymentQueue = \Illuminate\Support\Facades\DB::table('pendaftar')
            ->whereIn('status_pembayaran', ['pending', 'belum'])
            ->orderByRaw("CASE WHEN status_pembayaran = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('created_at')->limit(5)
            ->get(['id','nama','program','biaya','status_pembayaran','created_at']);

        $activity = [];
        foreach (\Illuminate\Support\Facades\DB::table('pendaftar')->orderByDesc('created_at')->limit(4)
            ->get(['nama','program','created_at']) as $item) {
            $activity[] = ['time'=>(string)$item->created_at, 'icon'=>'person_add',
                'text'=>$item->nama.' mendaftar program '.ucfirst((string)$item->program),
                'href'=>route('portal.admin.enrollments')];
        }
        foreach (\Illuminate\Support\Facades\DB::table('jurnal_peserta as j')
            ->leftJoin('pendaftar as p','p.id','=','j.pendaftar_id')->orderByDesc('j.diunggah_pada')->limit(4)
            ->get(['j.judul_jurnal','j.diunggah_pada','p.nama']) as $item) {
            $activity[] = ['time'=>(string)$item->diunggah_pada, 'icon'=>'upload_file',
                'text'=>($item->nama ?: 'Peserta').' mengunggah tugas “'.$item->judul_jurnal.'”',
                'href'=>route('portal.admin.journals')];
        }
        usort($activity, fn ($a,$b) => strcmp($b['time'],$a['time']));
        $activity = array_slice($activity, 0, 6);

        return view('portal.admin-dashboard', compact(
            'summary','pendingTasks','upcomingAgenda','programs','paymentQueue','activity'
        ));
    })->middleware(ActiveRole::class.':admin')->name('portal.admin.dashboard');

    Route::get('/admin/program.php', [\App\Http\Controllers\AdminProgramController::class, 'index'])
        ->middleware(ActiveRole::class.':admin')->name('portal.admin.program');
    Route::post('/admin/program.php', [\App\Http\Controllers\AdminProgramController::class, 'store'])
        ->middleware(ActiveRole::class.':admin')->name('portal.admin.program.update');
    Route::get('/portal/admin', [FinancePortalController::class,'admin'])
        ->middleware(ActiveRole::class.':admin')->name('portal.admin');
    Route::get('/portal/struk/{id}',[FinancePortalController::class,'receipt'])->whereNumber('id')->name('portal.receipt');
    Route::middleware(ActiveRole::class.':user')->group(function():void {
        Route::get('/portal/peserta/daftar',[FinancePortalController::class,'create'])->name('portal.enroll');
        Route::post('/portal/peserta/daftar',[FinancePortalController::class,'store'])->name('portal.enroll.store');
    });
    Route::middleware(ActiveRole::class.':admin')->group(function():void {
        Route::get('/portal/admin/jurnal',[AdminAcademicController::class,'index'])->name('portal.admin.journals');
        Route::post('/portal/admin/jurnal/materi',[AdminAcademicController::class,'storeMaterial'])->middleware('throttle:6,1')->name('portal.admin.journals.materials.store');
        Route::delete('/portal/admin/jurnal/materi/{id}',[AdminAcademicController::class,'deleteMaterial'])->whereNumber('id')->name('portal.admin.journals.materials.delete');
        Route::get('/portal/admin/ekspor/donasi.csv',[AdminExportController::class,'donations'])->name('portal.admin.export.donations');
        Route::get('/portal/admin/ekspor/pembayaran.csv',[AdminExportController::class,'payments'])->name('portal.admin.export.payments');
        Route::get('/portal/admin/pengajar',[AdminStaffController::class,'index'])->name('portal.admin.staff');
        Route::post('/portal/admin/pengajar',[AdminStaffController::class,'upsert'])->middleware('throttle:6,1')->name('portal.admin.staff.upsert');
        Route::post('/portal/admin/pengajar/{id}/aktif',[AdminStaffController::class,'toggle'])->whereNumber('id')->name('portal.admin.staff.toggle');
        Route::post('/portal/admin/pengajar/{id}/reset-sandi',[AdminStaffController::class,'resetPassword'])->whereNumber('id')->middleware('throttle:6,1')->name('portal.admin.staff.reset');
        Route::delete('/portal/admin/pengajar/{id}',[AdminStaffController::class,'destroy'])->whereNumber('id')->name('portal.admin.staff.delete');
        Route::get('/portal/admin/agenda',[PortalDashboardController::class,'adminAgenda'])->name('portal.admin.agenda');
        Route::get('/portal/admin/pendaftar',[ManualFinanceController::class,'adminEnrollments'])->name('portal.admin.enrollments');
        Route::post('/portal/admin/pendaftar/{id}/dihubungi',[ManualFinanceController::class,'markContacted'])->whereNumber('id')->name('portal.admin.enrollments.contact');
        Route::get('/portal/admin/donasi',[ManualFinanceController::class,'adminDonations'])->name('portal.admin.donations');
        Route::post('/portal/admin/donasi/{id}/terima',[ManualFinanceController::class,'acceptDonation'])->whereNumber('id')->name('portal.admin.donations.accept');
        Route::delete('/portal/admin/donasi/{id}',[ManualFinanceController::class,'deleteDonation'])->whereNumber('id')->name('portal.admin.donations.delete');
        Route::post('/portal/admin/agenda',[PortalDashboardController::class,'adminAgenda']);
        Route::get('/portal/admin/artikel',[PublicContentController::class,'adminArticles'])->name('portal.admin.articles');
        Route::post('/portal/admin/artikel',[PublicContentController::class,'storeArticle'])->name('portal.admin.articles.store');
        Route::delete('/portal/admin/artikel/{id}',[PublicContentController::class,'deleteArticle'])->whereNumber('id')->name('portal.admin.articles.delete');
        Route::post('/portal/admin/pembayaran/{id}/konfirmasi',[FinancePortalController::class,'confirm'])->whereNumber('id')->name('portal.payment.confirm');
        Route::post('/portal/admin/pembayaran/{id}/batal',[FinancePortalController::class,'cancel'])->whereNumber('id')->name('portal.payment.cancel');
    });
    Route::get('/portal/materi/{id}/unduh',[AcademicFilesController::class,'material'])->whereNumber('id')->name('portal.material.download');
    Route::get('/portal/tugas/{id}/unduh',[AcademicFilesController::class,'journal'])->whereNumber('id')->name('portal.journal.download');
    Route::middleware(ActiveRole::class.':user')->group(function():void {
        Route::get('/portal/peserta/unggah',[AcademicFilesController::class,'uploadForm'])->name('portal.upload');
        Route::post('/portal/peserta/unggah',[AcademicFilesController::class,'upload'])->name('portal.upload.store');
        Route::post('/portal/peserta/tugas/{id}/sembunyikan',[AcademicFilesController::class,'hide'])->whereNumber('id')->name('portal.tasks.hide');
    });
    Route::middleware(ActiveRole::class.':'.implode(',',User::STAFF_ROLES))->group(function():void {
        Route::get('/portal/pengajar/agenda', [PortalDashboardController::class, 'agenda'])->name('portal.agenda');
        Route::get('/portal/pengajar/perwalian',[TeacherWorkController::class,'mentoring'])->name('portal.mentoring');
        Route::post('/portal/pengajar/perwalian',[TeacherWorkController::class,'mentoring']);
        Route::get('/portal/pengajar/materi',[TeacherWorkController::class,'materials'])->name('portal.materials');
        Route::post('/portal/pengajar/materi',[TeacherWorkController::class,'storeMaterial'])->name('portal.materials.store');
        Route::get('/portal/pengajar/tugas',[TeacherWorkController::class,'tasks'])->name('portal.tasks');
        Route::post('/portal/pengajar/tugas/{id}/nilai',[TeacherWorkController::class,'grade'])->whereNumber('id')->name('portal.tasks.grade');
        Route::get('/portal/pengajar/rpp',[TeacherWorkController::class,'plans'])->name('portal.plans');
        Route::post('/portal/pengajar/rpp',[TeacherWorkController::class,'addPlan'])->name('portal.plans.store');
        Route::delete('/portal/pengajar/rpp/{id}',[TeacherWorkController::class,'deletePlan'])->whereNumber('id')->name('portal.plans.delete');
        Route::get('/portal/pengajar/rekap',[TeacherWorkController::class,'attendanceReport'])->name('portal.attendance.report');
        Route::post('/portal/pengajar/rekap',[TeacherWorkController::class,'saveAgreement'])->name('portal.attendance.schedule');
        Route::get('/portal/pengajar/absensi',[TeacherWorkController::class,'attendance'])->name('portal.attendance');
        Route::post('/portal/pengajar/absensi',[TeacherWorkController::class,'saveAttendance'])->name('portal.attendance.store');
    });
});
