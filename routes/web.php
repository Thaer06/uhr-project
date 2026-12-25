<?php

use App\Http\Controllers\AuthController;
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

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// مسارات الأدوار الخمسة المحمية بالـ Middleware
Route::middleware(['auth', 'role:patient'])->prefix('patient')->name('patient.')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard', [
        'roleTitle' => 'لوحة المريض - ملفي الصحي الموحد',
        'description' => 'هنا ستظهر بطاقة الطوارئ، رمز الـ QR الثابت، سجل زياراتك، وإدارة صلاحيات الأطباء وسجل التدقيق.',
    ]))->name('dashboard');
});

Route::middleware(['auth', 'role:doctor'])->prefix('doctor')->name('doctor.')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard', [
        'roleTitle' => 'لوحة الطبيب',
        'description' => 'هنا ستبحث عن ملف المريض برمز QR/UUID وتتحقق بالـ PIN وتضيف الزيارات والوصفات الطبية.',
    ]))->name('dashboard');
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