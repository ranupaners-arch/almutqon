<?php
use App\Http\Controllers\LoginController;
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
});
