@extends('layouts.app')
@section('title', 'تسجيل الدخول - UHR')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-5">
        <div class="card shadow-sm p-4">
            <div class="text-center mb-4">
                <i class="bi bi-shield-lock-fill text-primary" style="font-size: 2.5rem;"></i>
                <h4 class="fw-bold mt-2">تسجيل الدخول</h4>
                <p class="text-muted small">منصة السجل الصحي الموحد والمحمول</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="example@uhr.ps">
                </div>

                <div class="mb-3">
                    <label class="form-label">كلمة المرور</label>
                    <input type="password" name="password" class="form-control" required placeholder="••••••••">
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">تذكرني على هذا الجهاز</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2">دخول</button>
            </form>

            <hr class="my-4">
            <p class="text-center small mb-0">
                مريض جديد؟ <a href="{{ route('register') }}" class="fw-bold text-decoration-none">أنشئ ملفك الصحي الآن</a>
            </p>
        </div>
    </div>
</div>
@endsection