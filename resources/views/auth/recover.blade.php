@extends('layouts.app')
@section('title', 'استعادة رمز الحماية أو كلمة المرور (OTP) - UHR')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm p-4">
            <div class="text-center mb-4">
                <div class="display-6 text-primary mb-2">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h4 class="fw-bold text-primary mb-1">استعادة رمز الحماية (PIN) أو كلمة المرور</h4>
                <p class="text-muted small mb-0">
                    عبر رمز تحقق لمرة واحدة (OTP) لرقم الهاتف المسجّل والمتحقّق منه
                </p>
            </div>

            {{-- تنبيه محاكاة SMS لبيئة العرض والمناقشة --}}
            @if (session('simulated_sms'))
                @php $sms = session('simulated_sms'); @endphp
                <div class="alert alert-warning border border-warning border-2 shadow-sm mb-4">
                    <div class="d-flex align-items-center gap-2 fw-bold text-dark mb-2">
                        <i class="bi bi-chat-dots-fill fs-5 text-warning"></i>
                        <span>وضع محاكاة الرسائل النصية (SMS Simulation)</span>
                    </div>
                    <div class="small mb-2">
                        <strong>تنبيه:</strong> هذه محاكاة لبيئة العرض فقط ولم يتم إرسال رسالة SMS فعلية إلى الهاتف.
                    </div>
                    <div class="bg-white rounded p-2 border small">
                        <div><strong>إلى الرقم:</strong> <span dir="ltr">{{ $sms['phone'] }}</span></div>
                        <div><strong>الغرض:</strong> {{ $sms['purpose'] }}</div>
                        <div class="mt-2">
                            <strong>رمز التحقق (OTP):</strong>
                            <span class="badge bg-dark fs-6 px-3 py-2 ms-1" dir="ltr">{{ $sms['code'] }}</span>
                        </div>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- المرحلة 1: طلب إرسال رمز OTP --}}
            <form method="POST" action="{{ route('recover.send') }}" class="bg-light p-3 rounded border mb-4">
                @csrf
                <h6 class="fw-bold text-primary mb-3">
                    1. طلب رمز التحقق (OTP)
                </h6>

                <div class="mb-3">
                    <label for="identifier" class="form-label fw-bold small">
                        البريد الإلكتروني أو رقم الهوية أو رقم الملف الطبي (MRN)
                    </label>
                    <input
                        type="text"
                        id="identifier"
                        name="identifier"
                        value="{{ old('identifier') }}"
                        class="form-control"
                        placeholder="مثال: 401234567 أو UHR-2026-100001"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="reset_type" class="form-label fw-bold small">نوع الاستعادة المطلوب</label>
                    <select id="reset_type" name="reset_type" class="form-select" required>
                        <option value="pin" @selected(old('reset_type', 'pin') === 'pin')>
                            استعادة رمز الحماية (PIN) للمريض
                        </option>
                        <option value="password" @selected(old('reset_type') === 'password')>
                            استعادة كلمة مرور الحساب
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold">
                    <i class="bi bi-send-fill me-1"></i> إرسال رمز التحقق (OTP)
                </button>
            </form>

            {{-- المرحلة 2: إدخال رمز OTP وتعيين القيمة الجديدة --}}
            @if (session('otp_sent') || $errors->hasAny(['otp', 'new_pin', 'new_password']))
                @php $currentType = old('reset_type', 'pin'); @endphp
                <form method="POST" action="{{ route('recover.reset') }}" class="p-3 rounded border border-primary">
                    @csrf
                    <input type="hidden" name="identifier" value="{{ old('identifier') }}">
                    <input type="hidden" name="reset_type" value="{{ $currentType }}">

                    <h6 class="fw-bold text-success mb-3">
                        2. تأكيد رمز التحقق وتعيين {{ $currentType === 'pin' ? 'رمز الحماية (PIN) الجديد' : 'كلمة المرور الجديدة' }}
                    </h6>

                    <div class="mb-3">
                        <label for="otp" class="form-label fw-bold small">رمز التحقق (6 أرقام)</label>
                        <input
                            type="text"
                            id="otp"
                            name="otp"
                            class="form-control text-center fw-bold"
                            maxlength="6"
                            pattern="\d{6}"
                            placeholder="••••••"
                            dir="ltr"
                            required
                        >
                    </div>

                    @if ($currentType === 'pin')
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="new_pin" class="form-label fw-bold small">رمز الحماية الجديد (4 أرقام)</label>
                                <input
                                    type="password"
                                    id="new_pin"
                                    name="new_pin"
                                    class="form-control text-center"
                                    maxlength="4"
                                    pattern="\d{4}"
                                    placeholder="••••"
                                    dir="ltr"
                                    required
                                >
                            </div>
                            <div class="col-md-6">
                                <label for="new_pin_confirmation" class="form-label fw-bold small">تأكيد رمز الحماية</label>
                                <input
                                    type="password"
                                    id="new_pin_confirmation"
                                    name="new_pin_confirmation"
                                    class="form-control text-center"
                                    maxlength="4"
                                    pattern="\d{4}"
                                    placeholder="••••"
                                    dir="ltr"
                                    required
                                >
                            </div>
                        </div>
                    @else
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label for="new_password" class="form-label fw-bold small">كلمة المرور الجديدة (8+ خانات)</label>
                                <input
                                    type="password"
                                    id="new_password"
                                    name="new_password"
                                    class="form-control"
                                    minlength="8"
                                    required
                                >
                            </div>
                            <div class="col-md-6">
                                <label for="new_password_confirmation" class="form-label fw-bold small">تأكيد كلمة المرور</label>
                                <input
                                    type="password"
                                    id="new_password_confirmation"
                                    name="new_password_confirmation"
                                    class="form-control"
                                    minlength="8"
                                    required
                                >
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-success w-100 fw-bold">
                        <i class="bi bi-check-circle-fill me-1"></i> تأكيد وإعادة التعيين
                    </button>
                </form>
            @endif

            <div class="alert alert-light border small mt-4 mb-3">
                <i class="bi bi-hospital me-1 text-primary"></i>
                <strong>تعذّرت الاستعادة عبر الهاتف؟</strong>
                يمكنك التوجه حضورياً إلى <strong>موظف الاستقبال</strong> في المنشأة الصحية لإعادة ضبط رمز الحماية (PIN) بعد التحقق من هويتك الشخصية دون كشف الرمز القديم.
            </div>

            <div class="text-center small">
                <a href="{{ route('login') }}" class="text-decoration-none fw-bold">
                    <i class="bi bi-arrow-right me-1"></i> العودة إلى تسجيل الدخول
                </a>
            </div>
        </div>
    </div>
</div>
@endsection