<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\EmergencyCardController;
use App\Http\Controllers\FacilityAdminController;
use App\Http\Controllers\HealthAuthorityController;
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

// 1. مسارات المريض
Route::middleware(['auth', 'role:patient'])->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [PatientController::class, 'updateProfile'])->name('profile.update');
    Route::put('/pin', [PatientController::class, 'updatePin'])->name('pin.update');
    Route::post('/permissions/{permission}/revoke', [PatientController::class, 'revokePermission'])->name('permissions.revoke');
});

// 2. مسارات الطبيب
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

// 3. مسارات مدير المنشأة الصحية
Route::middleware(['auth', 'role:facility_admin'])->prefix('facility')->name('facility.')->group(function () {
    Route::get('/dashboard', [FacilityAdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/doctors', [FacilityAdminController::class, 'storeDoctor'])->name('doctors.store');
    Route::post('/doctors/{doctor}/toggle', [FacilityAdminController::class, 'toggleDoctor'])->name('doctors.toggle');
    Route::put('/medications/{medication}', [FacilityAdminController::class, 'updateMedication'])->name('medications.update');
});

// 4. مسارات الجهة الصحية (الإحصائيات المجمّعة)
Route::middleware(['auth', 'role:health_authority'])->prefix('health')->name('health.')->group(function () {
    Route::get('/dashboard', [HealthAuthorityController::class, 'dashboard'])->name('dashboard');
});

// 5. مسارات مدير النظام العام
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/facilities', [AdminController::class, 'storeFacility'])->name('facilities.store');
    Route::post('/facilities/{facility}/toggle', [AdminController::class, 'toggleFacility'])->name('facilities.toggle');
    Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
});