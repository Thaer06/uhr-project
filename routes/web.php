<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\EmergencyCardController;
use App\Http\Controllers\FacilityAdminController;
use App\Http\Controllers\HealthAuthorityController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReceptionistController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? AuthController::redirectByRole(Auth::user())
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// استعادة رمز الحماية (PIN) أو كلمة المرور عبر OTP (محاكاة SMS)
Route::get('/recover', [AuthController::class, 'showRecover'])->name('recover');
Route::post('/recover/send', [AuthController::class, 'sendRecoveryOtp'])->name('recover.send');
Route::post('/recover/reset', [AuthController::class, 'resetWithOtp'])->name('recover.reset');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/phone/verify/send', [AuthController::class, 'sendPhoneVerificationOtp'])->name('phone.otp.send');
    Route::post('/phone/verify/confirm', [AuthController::class, 'verifyPhoneOtp'])->name('phone.otp.verify');
});

// 1. مسارات المريض
Route::middleware(['auth', 'role:patient'])->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', [PatientController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [PatientController::class, 'updateProfile'])->name('profile.update');
    Route::put('/pin', [PatientController::class, 'updatePin'])->name('pin.update');
    Route::post('/permissions/{permission}/revoke', [PatientController::class, 'revokePermission'])->name('permissions.revoke');
});

// بطاقة الطوارئ عبر رمز QR النشط (UUID) — موضوعة بعد مسارات المريض لمنع التعارض مع /patient/dashboard
Route::get('/patient/{uuid}', [EmergencyCardController::class, 'show'])->name('emergency.card');

// 2. مسارات موظف الاستقبال (Receptionist)
Route::middleware(['auth', 'role:receptionist'])->prefix('reception')->name('reception.')->group(function () {
    Route::get('/dashboard', [ReceptionistController::class, 'dashboard'])->name('dashboard');
    Route::post('/patients', [ReceptionistController::class, 'storePatient'])->name('patients.store');
    Route::post('/patients/{patient}/verify-phone', [ReceptionistController::class, 'verifyPhone'])->name('patients.verify_phone');
    Route::post('/patients/{patient}/reprint', [ReceptionistController::class, 'reprintCard'])->name('patients.reprint');
    Route::post('/patients/{patient}/replace', [ReceptionistController::class, 'replaceLostCard'])->name('patients.replace');
    Route::post('/patients/{patient}/reset-pin', [ReceptionistController::class, 'resetPin'])->name('patients.reset_pin');
});

// 3. مسارات الطبيب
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

// 4. مسارات مدير المنشأة الصحية
Route::middleware(['auth', 'role:facility_admin'])->prefix('facility')->name('facility.')->group(function () {
    Route::get('/dashboard', [FacilityAdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/doctors', [FacilityAdminController::class, 'storeDoctor'])->name('doctors.store');
    Route::post('/doctors/{doctor}/toggle', [FacilityAdminController::class, 'toggleDoctor'])->name('doctors.toggle');
    Route::put('/medications/{medication}', [FacilityAdminController::class, 'updateMedication'])->name('medications.update');
});

// 5. مسارات الجهة الصحية (الإحصائيات المجمّعة)
Route::middleware(['auth', 'role:health_authority'])->prefix('health')->name('health.')->group(function () {
    Route::get('/dashboard', [HealthAuthorityController::class, 'dashboard'])->name('dashboard');
});

// 6. مسارات مدير النظام العام
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/facilities', [AdminController::class, 'storeFacility'])->name('facilities.store');
    Route::post('/facilities/{facility}/toggle', [AdminController::class, 'toggleFacility'])->name('facilities.toggle');
    Route::post('/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('users.toggle');
});