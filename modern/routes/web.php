<?php
use App\Http\Controllers\LoginController;
use App\Http\Controllers\AcademicFilesController;
use App\Http\Controllers\TeacherWorkController;
use App\Http\Controllers\PortalDashboardController;
use App\Http\Middleware\ActiveRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/login', fn () => view('auth.login'))->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware(['auth', ActiveRole::class])->group(function (): void {
    Route::get('/portal', fn (Request $request) => view('portal.home', ['account' => $request->user()]))->name('portal');
    Route::get('/portal/peserta', [PortalDashboardController::class, 'student'])
        ->middleware(ActiveRole::class.':user')->name('portal.student');
    Route::get('/portal/pengajar', [PortalDashboardController::class, 'teacher'])
        ->middleware(ActiveRole::class.':'.implode(',', User::STAFF_ROLES))->name('portal.teacher');
    Route::get('/portal/direktur', fn () => response('Area direktur (pilot)'))
        ->middleware(ActiveRole::class.':direktur')->name('portal.director');
    Route::get('/portal/admin', fn () => response('Area admin (pilot)'))
        ->middleware(ActiveRole::class.':admin')->name('portal.admin');
    Route::get('/portal/materi/{id}/unduh',[AcademicFilesController::class,'material'])->whereNumber('id')->name('portal.material.download');
    Route::get('/portal/tugas/{id}/unduh',[AcademicFilesController::class,'journal'])->whereNumber('id')->name('portal.journal.download');
    Route::middleware(ActiveRole::class.':user')->group(function():void {
        Route::get('/portal/peserta/unggah',[AcademicFilesController::class,'uploadForm'])->name('portal.upload');
        Route::post('/portal/peserta/unggah',[AcademicFilesController::class,'upload'])->name('portal.upload.store');
        Route::post('/portal/peserta/tugas/{id}/sembunyikan',[AcademicFilesController::class,'hide'])->whereNumber('id')->name('portal.tasks.hide');
    });
    Route::middleware(ActiveRole::class.':'.implode(',',User::STAFF_ROLES))->group(function():void {
        Route::get('/portal/pengajar/tugas',[TeacherWorkController::class,'tasks'])->name('portal.tasks');
        Route::post('/portal/pengajar/tugas/{id}/nilai',[TeacherWorkController::class,'grade'])->whereNumber('id')->name('portal.tasks.grade');
        Route::get('/portal/pengajar/rpp',[TeacherWorkController::class,'plans'])->name('portal.plans');
        Route::post('/portal/pengajar/rpp',[TeacherWorkController::class,'addPlan'])->name('portal.plans.store');
        Route::delete('/portal/pengajar/rpp/{id}',[TeacherWorkController::class,'deletePlan'])->whereNumber('id')->name('portal.plans.delete');
        Route::get('/portal/pengajar/absensi',[TeacherWorkController::class,'attendance'])->name('portal.attendance');
        Route::post('/portal/pengajar/absensi',[TeacherWorkController::class,'saveAttendance'])->name('portal.attendance.store');
    });
});
