@extends('layouts.app')
@section('title', 'إنشاء ملف مريض جديد - UHR')

@section('content')
<div class="row justify-content-center mt-2">
    <div class="col-md-7">
        <div class="card shadow-sm p-4">
            <h4 class="fw-bold text-primary mb-1">إنشاء ملف صحي موحد جديد</h4>
            <p class="text-muted small mb-4">سيتم توليد رمز QR ثابت ومشفّر لملفك تلقائياً فور التسجيل.</p>

            @if ($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">الاسم الرباعي</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">رقم الهوية</label>
                        <input type="text" name="national_id" class="form-control" value="{{ old('national_id') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">البريد الإلكتروني</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">رقم الجوال</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">المحافظة</label>
                        <select name="governorate" class="form-select" required>
                            <option value="شمال غزة">شمال غزة</option>
                            <option value="غزة" selected>غزة</option>
                            <option value="الوسطى">الوسطى</option>
                            <option value="خانيونس">خانيونس</option>
                            <option value="رفح">رفح</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">فصيلة الدم</label>
                        <select name="blood_type" class="form-select">
                            <option value="">غير معروف</option>
                            @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">رمز PIN للوصول (4 أرقام)</label>
                        <input type="password" name="access_pin" maxlength="4" class="form-control" required placeholder="مثال: 1234">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">كلمة المرور</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">تأكيد كلمة المرور</label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mt-4">إنشاء الملف الصحي</button>
            </form>
        </div>
    </div>
</div>
@endsection