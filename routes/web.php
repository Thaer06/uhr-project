<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\EmergencyCardController;
use App\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? AuthController::redirectByRole(Auth::user())
        : redirect()->route('login');
});

// بطاقة الطوارئ العامة عبر رمز QR الثابت (UUID)
Route::get('/emergency/{uuid}', [EmergencyCardController::class, 'show'])->name('emergency.card');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// مسارات المريض
Route::middleware(['auth', 'role:patient'])->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [PatientController::class, 'updateProfile'])->name('profile.update');
    Route::put('/pin', [PatientController::class, 'updatePin'])->name('pin.update');
    Route::post('/permissions/{permission}/revoke', [PatientController::class, 'revokePermission'])->name('permissions.revoke');
});

// مسارات الطبيب
Route::middleware(['auth', 'role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/dashboard', [DoctorController::class, 'dashboard'])->name('dashboard');
    Route::post('/patients/search', [DoctorController::class, 'searchPatient'])->name('patients.search');
    Route::get('/patients/{patient}/unlock', [DoctorController::class, 'showUnlock'])->name('patients.unlock');
    Route::post('/patients/{patient}/unlock/pin', [DoctorController::class, 'unlockWithPin'])->name('patients.unlock.pin');
    Route::post('/patients/{patient}/unlock/emergency', [DoctorController::class, 'emergencyOverride'])->name('patients.unlock.emergency');
    Route::get('/patients/{patient}', [DoctorController::class, 'showPatient'])->name('patients.show');
    Route::post('/patients/{patient}/visits', [DoctorController::class, 'storeVisit'])->name('patients.visits.store');
    Route::delete('/visits/{visit}', [DoctorController::class, 'destroyVisit'])->name('visits.destroy');
});

Route::middleware(['auth', 'role:facility_admin'])->prefix('facility')->name('facility.')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard', [
        'roleTitle' => 'لوحة مدير المنشأة الصحية',
        'description' => 'هنا ستدير أطباء المنشأة وتراقب سجل التدقيق وتوفر الأدوية.',
    ]))->name('dashboard');
});

Route::middleware(['auth', 'role:health_authority'])->prefix('health')->name('health.')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard', [
        'roleTitle' => 'لوحة الجهة الصحية (الإحصائيات المجمّعة)',
        'description' => 'هنا ستظهر الإحصائيات مجهولة الهوية ومؤشرات نقص الأدوية والرسوم البيانية.',
    ]))->name('dashboard');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard', [
        'roleTitle' => 'لوحة مدير النظام العام',
        'description' => 'هنا ستدير المنشآت، المستخدمين، وسجلات التدقيق على مستوى النظام.',
    ]))->name('dashboard');
});