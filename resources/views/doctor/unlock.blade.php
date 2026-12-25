@extends('layouts.app')
@section('title', 'التحقق من صلاحية الوصول - UHR')

@section('content')
<div class="mb-3">
    <a href="{{ route('doctor.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-right"></i> العودة للوحة الطبيب
    </a>
</div>

<div class="card shadow-sm p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">{{ $patient->user->name }}</h4>
            <div class="text-muted small">
                رقم الهوية: <strong>{{ $patient->user->national_id }}</strong> |
                المحافظة: {{ $patient->governorate ?? '-' }}
            </div>
        </div>
        <div class="bg-danger text-white rounded px-3 py-2 text-center">
            <div class="small">فصيلة الدم</div>
            <div class="fs-4 fw-bold" dir="ltr">{{ $patient->blood_type ?? '?' }}</div>
        </div>
    </div>

    @if ($patient->show_emergency_card)
        <hr>
        <div class="row g-2 small">
            <div class="col-md-6">
                <div class="alert alert-danger mb-0 py-2">
                    <strong>الحساسية:</strong> {{ $patient->allergies ?: 'لا توجد حساسية مسجلة' }}
                </div>
            </div>
            <div class="col-md-6">
                <div class="alert alert-warning mb-0 py-2">
                    <strong>الأمراض المزمنة:</strong> {{ $patient->chronic_diseases ?: 'لا توجد أمراض مزمنة مسجلة' }}
                </div>
            </div>
        </div>
    @endif
</div>

<div class="row g-4">
    {{-- الخيار الأول: الدخول عبر رمز PIN من المريض --}}
    <div class="col-md-6">
        <div class="card shadow-sm p-4 h-100 border-top border-primary border-4">
            <h5 class="fw-bold text-primary mb-2">
                <i class="bi bi-key-fill me-1"></i> التحقق برمز الوصول السريع (PIN)
            </h5>
            <p class="text-muted small">اطلب من المريض رمز الـ PIN المكوّن من 4 أرقام لفتح سجله الطبي الكامل لمدة 24 ساعة.</p>

            @error('access_pin')
                <div class="alert alert-danger py-2 small">{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('doctor.patients.unlock.pin', $patient) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">رمز PIN (4 أرقام)</label>
                    <input type="password" name="access_pin" maxlength="4" class="form-control form-control-lg text-center" required placeholder="••••" autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-bold">تحقق وافتح السجل</button>
            </form>
        </div>
    </div>

    {{-- الخيار الثاني: تجاوز الطوارئ --}}
    <div class="col-md-6">
        <div class="card shadow-sm p-4 h-100 border-top border-danger border-4">
            <h5 class="fw-bold text-danger mb-2">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> دخول الطوارئ (Emergency Override)
            </h5>
            <p class="text-muted small">يُستخدم فقط في الحالات الحرجة عندما يتعذر أخذ الرمز من المريض. يتم توثيق السبب وإشعار المريض في سجل التدقيق لمدة ساعتين.</p>

            @error('reason')
                <div class="alert alert-danger py-2 small">{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('doctor.patients.unlock.emergency', $patient) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-bold">مبرّر حالة الطوارئ</label>
                    <textarea name="reason" rows="2" class="form-control" required placeholder="مثال: مريض فاقد للوعي في قسم الطوارئ ويحتاج مراجعة التاريخ الدوائي فوراً">{{ old('reason') }}</textarea>
                </div>
                <button type="submit" class="btn btn-danger w-100 fw-bold">تفعيل دخول الطوارئ</button>
            </form>
        </div>
    </div>
</div>
@endsection