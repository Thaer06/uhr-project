@extends('layouts.app')
@section('title', 'بطاقة الطوارئ الطبية - UHR')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow border-top border-danger border-5">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <span class="badge bg-danger px-3 py-2 mb-1">
                            <i class="bi bi-heart-pulse-fill me-1"></i> بطاقة طوارئ طبية
                        </span>
                        <h4 class="fw-bold mb-0">{{ $patient->user->name }}</h4>
                        <small class="text-muted">المحافظة: {{ $patient->governorate ?? 'غير محدد' }}</small>
                    </div>
                    <div class="text-center bg-danger text-white rounded p-3" style="min-width: 90px;">
                        <div class="small">فصيلة الدم</div>
                        <div class="fs-2 fw-bold">{{ $patient->blood_type ?? '؟' }}</div>
                    </div>
                </div>

                <hr>

                @if ($patient->show_emergency_card)
                    <div class="alert alert-danger">
                        <h6 class="fw-bold mb-1">
                            <i class="bi bi-exclamation-octagon-fill me-1"></i> الحساسية (تحذير طبي هام):
                        </h6>
                        <p class="mb-0">{{ $patient->allergies ?: 'لا توجد حساسية مسجلة.' }}</p>
                    </div>

                    <div class="alert alert-warning">
                        <h6 class="fw-bold mb-1">
                            <i class="bi bi-activity me-1"></i> الأمراض المزمنة:
                        </h6>
                        <p class="mb-0">{{ $patient->chronic_diseases ?: 'لا توجد أمراض مزمنة مسجلة.' }}</p>
                    </div>

                    <div class="bg-light border rounded p-3 mb-3">
                        <h6 class="fw-bold text-primary mb-2">
                            <i class="bi bi-telephone-fill me-1"></i> جهة الاتصال في حالة الطوارئ:
                        </h6>
                        <p class="mb-1"><strong>الاسم:</strong> {{ $patient->emergency_contact_name ?? 'غير مسجل' }}</p>
                        @if ($patient->emergency_contact_phone)
                            <p class="mb-0">
                                <strong>الهاتف:</strong>
                                <a href="tel:{{ $patient->emergency_contact_phone }}" class="btn btn-sm btn-success ms-2">
                                    <i class="bi bi-telephone-outbound"></i> {{ $patient->emergency_contact_phone }}
                                </a>
                            </p>
                        @endif
                    </div>
                @else
                    <div class="alert alert-secondary">
                        قام صاحب الملف بإخفاء بيانات بطاقة الطوارئ العامة. يلزم تسجيل دخول الطبيب واستخدام رمز الوصول (PIN) للاطلاع على السجل.
                    </div>
                @endif

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4 pt-3 border-top">
                    <small class="text-muted">
                        <i class="bi bi-shield-lock"></i> تم تسجيل هذا الوصول تلقائياً في سجل التدقيق.
                    </small>
                    @auth
                        @if (auth()->user()->role === 'doctor')
                            <a href="{{ route('doctor.dashboard') }}" class="btn btn-primary btn-sm fw-bold">
                                الانتقال للوحة الطبيب لفتح الملف الكامل
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm fw-bold">
                            دخول الأطباء للملف الكامل
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</div>
@endsection