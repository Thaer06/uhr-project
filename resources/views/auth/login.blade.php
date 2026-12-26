@extends('layouts.app')
@section('title', 'تسجيل الدخول - السجل الصحي الموحد (UHR)')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm p-4">
            <div class="text-center mb-4">
                <div class="display-6 text-primary mb-2">
                    <i class="bi bi-heart-pulse-fill"></i>
                </div>
                <h4 class="fw-bold text-primary mb-1">السجل الصحي الموحد (UHR)</h4>
                <p class="text-muted small mb-0">تسجيل الدخول إلى البوابة الإلكترونية</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger small">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="mb-3">
                    <label for="login" class="form-label fw-bold small">
                        البريد الإلكتروني أو رقم الهوية أو رقم الملف الطبي (MRN)
                    </label>
                    <input
                        type="text"
                        id="login"
                        name="login"
                        value="{{ old('login') }}"
                        class="form-control @error('login') is-invalid @enderror"
                        placeholder="مثال: patient@uhr.ps أو 401234567 أو UHR-2026-100001"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-bold small">كلمة المرور</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="••••••••"
                        required
                    >
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3 small">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">تذكرني</label>
                    </div>
                    <a href="{{ route('recover') }}" class="text-decoration-none fw-bold">
                        استعادة كلمة المرور / رمز PIN (OTP)
                    </a>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                    <i class="bi bi-box-arrow-in-left me-1"></i> دخول
                </button>
            </form>

            <hr class="my-4">

            <div class="text-center small">
                مريض جديد؟
                <a href="{{ route('register') }}" class="fw-bold text-decoration-none">
                    إنشاء ملف صحي موحد جديد
                </a>
            </div>
        </div>

        {{-- مرجع سريع لحسابات الاختبار التجريبية --}}
        <div class="card shadow-sm mt-3 p-3 bg-light">
            <div class="small fw-bold text-secondary mb-2">
                <i class="bi bi-key-fill me-1"></i> حسابات التجربة (كلمة المرور للجميع: <code>12345678</code>)
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-borderless small mb-0">
                    <tbody>
                        <tr>
                            <td class="fw-bold">مريض:</td>
                            <td><code>patient@uhr.ps</code> أو <code>401234567</code> أو <code>UHR-2026-100001</code></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">استقبال:</td>
                            <td><code>reception@uhr.ps</code></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">طبيب:</td>
                            <td><code>doctor@uhr.ps</code></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">مدير منشأة:</td>
                            <td><code>facility@uhr.ps</code></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">جهة صحية:</td>
                            <td><code>health@uhr.ps</code></td>
                        </tr>
                        <tr>
                            <td class="fw-bold">مدير نظام:</td>
                            <td><code>admin@uhr.ps</code></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection