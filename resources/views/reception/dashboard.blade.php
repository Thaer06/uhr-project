@extends('layouts.app')
@section('title', 'لوحة موظف الاستقبال - UHR')

@section('content')
{{-- رأس المنشأة وتنبيه العزل السريري --}}
<div class="row g-3 mb-4 d-print-none">
    <div class="col-md-7">
        <div class="card shadow-sm p-3 h-100">
            <div class="text-muted small">مكتب الاستقبال - المنشأة الصحية</div>
            <h5 class="fw-bold text-primary mb-1">{{ $facility->name }}</h5>
            <div class="small text-secondary">{{ $facility->governorate }} - {{ $facility->address }}</div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="alert alert-info h-100 mb-0 d-flex align-items-center gap-2 small">
            <i class="bi bi-shield-lock-fill fs-4"></i>
            <div>
                <strong>نطاق الصلاحية (عزل سريري):</strong> يقتصر دورك على تسجيل المرضى وإدارة بطاقات الطوارئ وإعادة ضبط رمز الـ PIN حضورياً، دون عرض السجل الطبي أو الرمز القديم أو الموافقات.
            </div>
        </div>
    </div>
</div>

{{-- عرض أخطاء التحقق إن وجدت --}}
@if ($errors->any())
    <div class="alert alert-danger small d-print-none">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>يرجى مراجعة البيانات المدخلة:</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- بطاقة الطوارئ الجاهزة للطباعة (تظهر فور التسجيل أو إعادة الطباعة أو الاستبدال) --}}
@if ($cardPatient)
    <div class="card shadow-sm border-primary border-2 mb-4" id="printable-card">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center d-print-none">
            <span class="fw-bold">
                <i class="bi bi-qr-code me-1"></i> بطاقة الطوارئ النشطة الجاهزة للطباعة
            </span>
            <div class="d-flex gap-2">
                <button type="button" onclick="window.print()" class="btn btn-light btn-sm fw-bold">
                    <i class="bi bi-printer-fill me-1"></i> طباعة البطاقة
                </button>
                <a href="{{ route('reception.dashboard', ['q' => $search]) }}" class="btn btn-outline-light btn-sm">
                    إغلاق المعاينة
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-danger">بطاقة طوارئ UHR</span>
                        <span class="badge bg-dark" dir="ltr">{{ $cardPatient->mrn }}</span>
                        <span class="badge bg-danger-subtle text-danger border border-danger fw-bold" dir="ltr">
                            {{ $cardPatient->blood_type }}
                        </span>
                    </div>
                    <h5 class="fw-bold mb-1">{{ $cardPatient->user->name }}</h5>
                    <div class="small text-muted mb-2">
                        رقم الهوية: <code dir="ltr">{{ $cardPatient->user->national_id }}</code>
                        | المحافظة: {{ $cardPatient->governorate }}
                    </div>
                    <div class="small text-secondary">
                        <strong>تاريخ إصدار البطاقة النشطة:</strong>
                        <span dir="ltr">{{ $cardPatient->card_issued_at?->format('Y-m-d H:i') ?? '-' }}</span>
                    </div>
                    <div class="small text-muted mt-1">
                        <strong>معرّف البطاقة النشطة (UUID):</strong>
                        <code dir="ltr">{{ $cardPatient->uuid }}</code>
                    </div>
                    <div class="small text-muted mt-2">
                        * لا يحتوي رمز الـ QR على بيانات طبية مخزّنة بداخله؛ يعرض المسح ملخص الطوارئ فقط للطبيب المصرح.
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    @php $cardUrl = route('emergency.card', $cardPatient->uuid); @endphp
                    <div class="p-2 border rounded d-inline-block bg-white">
                        @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(150)->margin(1)->generate($cardUrl) !!}
                        @else
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($cardUrl) }}"
                                 alt="QR Code" width="150" height="150">
                        @endif
                    </div>
                    <div class="small text-muted mt-1 d-print-none">
                        <a href="{{ $cardUrl }}" target="_blank" class="text-decoration-none">
                            معاينة رابط البطاقة <i class="bi bi-box-arrow-up-left"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- التبويبات الرئيسية --}}
@php
    $openRegisterTab = old('name') || $errors->hasAny(['name', 'national_id', 'email', 'phone', 'password', 'access_pin', 'date_of_birth', 'blood_type']);
@endphp

<div class="card shadow-sm p-4 d-print-none">
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link {{ $openRegisterTab ? '' : 'active' }} fw-bold"
                    data-bs-toggle="tab" data-bs-target="#tab-patients" type="button">
                <i class="bi bi-people-fill me-1"></i> البحث وإدارة بطاقات المرضى
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $openRegisterTab ? 'active' : '' }} fw-bold"
                    data-bs-toggle="tab" data-bs-target="#tab-register" type="button">
                <i class="bi bi-person-plus-fill me-1"></i> تسجيل مريض جديد وإصدار بطاقة
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- التبويب 1: البحث وإدارة البطاقات وإعادة ضبط PIN --}}
        <div class="tab-pane fade {{ $openRegisterTab ? '' : 'show active' }}" id="tab-patients">
            <form method="GET" action="{{ route('reception.dashboard') }}" class="row g-2 mb-4">
                <div class="col-md-9">
                    <input type="text" name="q" value="{{ $search }}" class="form-control"
                           placeholder="ابحث باسم المريض، رقم الهوية، رقم الملف الطبي (MRN)، أو رقم الجوال...">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold flex-grow-1">
                        <i class="bi bi-search me-1"></i> بحث
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('reception.dashboard') }}" class="btn btn-outline-secondary">إلغاء</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>المريض ورقم الهوية</th>
                            <th>رقم الملف الثابت (MRN)</th>
                            <th>رقم الهاتف والتوثيق</th>
                            <th>إدارة بطاقة الطوارئ (QR)</th>
                            <th>إعادة ضبط PIN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($patients as $p)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $p->user->name }}</div>
                                    <div class="text-muted">هوية: <code dir="ltr">{{ $p->user->national_id }}</code></div>
                                </td>
                                <td>
                                    <span class="badge bg-dark" dir="ltr">{{ $p->mrn }}</span>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                        البطاقة: <code dir="ltr">{{ \Illuminate\Support\Str::limit($p->uuid, 13, '...') }}</code>
                                    </div>
                                </td>
                                <td>
                                    <div dir="ltr" class="text-end">{{ $p->user->phone ?? '-' }}</div>
                                    @if ($p->user->phone_verified_at)
                                        <span class="badge bg-success mt-1">
                                            <i class="bi bi-check-circle me-1"></i> موثّق
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('reception.patients.verify_phone', $p) }}" class="mt-1">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-warning btn-sm py-0 text-dark fw-bold">
                                                توثيق الهاتف حضورياً
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        {{-- إعادة طباعة تالفة (نفس UUID) --}}
                                        <form method="POST" action="{{ route('reception.patients.reprint', $p) }}">
                                            @csrf
                                            <input type="hidden" name="q" value="{{ $search }}">
                                            <button type="submit" class="btn btn-outline-primary btn-sm py-1">
                                                <i class="bi bi-printer me-1"></i> إعادة طباعة تالفة
                                            </button>
                                        </form>

                                        {{-- إلغاء مفقودة وإصدار بديل (UUID جديد) --}}
                                        <button type="button" class="btn btn-outline-danger btn-sm py-1"
                                                data-bs-toggle="modal" data-bs-target="#replaceCardModal-{{ $p->id }}">
                                            <i class="bi bi-arrow-repeat me-1"></i> إلغاء مفقودة / بديل
                                        </button>
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-outline-dark btn-sm py-1 w-100"
                                            data-bs-toggle="modal" data-bs-target="#resetPinModal-{{ $p->id }}">
                                        <i class="bi bi-key me-1"></i> ضبط PIN حضورياً
                                    </button>
                                </td>
                            </tr>

                            {{-- نافذة إلغاء بطاقة مفقودة / مسروقة --}}
                            <div class="modal fade" id="replaceCardModal-{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('reception.patients.replace', $p) }}">
                                            @csrf
                                            <input type="hidden" name="q" value="{{ $search }}">
                                            <div class="modal-header bg-danger text-white">
                                                <h6 class="modal-title fw-bold">
                                                    إلغاء بطاقة مفقودة وإصدار بديل - {{ $p->user->name }}
                                                </h6>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body small">
                                                <div class="alert alert-warning mb-3">
                                                    <strong>تنبيه أمني:</strong> سيؤدي هذا الإجراء إلى <strong>إبطال رمز الـ QR القديم فوراً</strong> وتوليد معرّف <code>UUID</code> جديد، مع بقاء رقم الملف الطبي <code dir="ltr">{{ $p->mrn }}</code> ثابتاً دون تغيير.
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label fw-bold">سبب الإلغاء والاستبدال</label>
                                                    <select name="reason" class="form-select form-select-sm" required>
                                                        <option value="lost">فقدان البطاقة</option>
                                                        <option value="stolen">سرقة البطاقة</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                                                <button type="submit" class="btn btn-danger btn-sm fw-bold">
                                                    تأكيد الإلغاء وإصدار بطاقة جديدة
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- نافذة إعادة ضبط PIN حضورياً --}}
                            <div class="modal fade" id="resetPinModal-{{ $p->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('reception.patients.reset_pin', $p) }}">
                                            @csrf
                                            <div class="modal-header bg-dark text-white">
                                                <h6 class="modal-title fw-bold">
                                                    إعادة ضبط رمز الحماية (PIN) حضورياً - {{ $p->user->name }}
                                                </h6>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body small">
                                                <div class="alert alert-light border mb-3">
                                                    يتم تعيين رمز حماية جديد بعد التحقق من هوية المريض حضورياً <strong>دون كشف الرمز القديم</strong>، وتُسجّل العملية في سجل التدقيق.
                                                </div>
                                                <div class="row g-2 mb-3">
                                                    <div class="col-6">
                                                        <label class="form-label fw-bold">رمز PIN الجديد (4 أرقام)</label>
                                                        <input type="password" name="new_pin" class="form-control text-center"
                                                               maxlength="4" pattern="\d{4}" placeholder="••••" dir="ltr" required>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label fw-bold">تأكيد رمز PIN</label>
                                                        <input type="password" name="new_pin_confirmation" class="form-control text-center"
                                                               maxlength="4" pattern="\d{4}" placeholder="••••" dir="ltr" required>
                                                    </div>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="identity_verified"
                                                           value="1" id="verifyId-{{ $p->id }}" required>
                                                    <label class="form-check-label fw-bold text-danger" for="verifyId-{{ $p->id }}">
                                                        أؤكد أنه تم التحقق حضورياً من الهوية الشخصية للمريض ({{ $p->user->national_id }}).
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
                                                <button type="submit" class="btn btn-dark btn-sm fw-bold">
                                                    حفظ رمز PIN الجديد
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    لا توجد نتائج مطابقة للبحث.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $patients->links('pagination::bootstrap-5') }}
            </div>
        </div>

        {{-- التبويب 2: تسجيل مريض جديد --}}
        <div class="tab-pane fade {{ $openRegisterTab ? 'show active' : '' }}" id="tab-register">
            <form method="POST" action="{{ route('reception.patients.store') }}" class="row g-3 small">
                @csrf

                <div class="col-12 fw-bold text-primary border-bottom pb-1">1. البيانات الشخصية وبيانات الدخول</div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">الاسم الكامل *</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">رقم الهوية *</label>
                    <input type="text" name="national_id" value="{{ old('national_id') }}" class="form-control form-control-sm" dir="ltr" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">البريد الإلكتروني *</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-sm" dir="ltr" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">رقم الجوال *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="form-control form-control-sm" dir="ltr" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">كلمة المرور الأولية (8+ خانات) *</label>
                    <input type="password" name="password" class="form-control form-control-sm" minlength="8" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">رمز الحماية PIN (4 أرقام) *</label>
                    <input type="password" name="access_pin" class="form-control form-control-sm text-center"
                           maxlength="4" pattern="\d{4}" placeholder="••••" dir="ltr" required>
                </div>

                <div class="col-12 fw-bold text-danger border-bottom pb-1 mt-3">2. بيانات بطاقة الطوارئ الأولية</div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">تاريخ الميلاد *</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">الجنس *</label>
                    <select name="gender" class="form-select form-select-sm" required>
                        <option value="male" @selected(old('gender') === 'male')>ذكر</option>
                        <option value="female" @selected(old('gender') === 'female')>أنثى</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">المحافظة *</label>
                    <select name="governorate" class="form-select form-select-sm" required>
                        @foreach (['شمال غزة', 'غزة', 'الوسطى', 'خانيونس', 'رفح'] as $gov)
                            <option value="{{ $gov }}" @selected(old('governorate', 'غزة') === $gov)>{{ $gov }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">فصيلة الدم *</label>
                    <select name="blood_type" class="form-select form-select-sm" dir="ltr" required>
                        @foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'unknown'] as $bt)
                            <option value="{{ $bt }}" @selected(old('blood_type') === $bt)>
                                {{ $bt === 'unknown' ? 'غير معروفة' : $bt }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">الحساسية المعروفة (تُحفظ مشفّرة)</label>
                    <textarea name="allergies" rows="2" class="form-control form-control-sm"
                              placeholder="مثال: حساسية من البنسلين...">{{ old('allergies') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-bold">الأمراض المزمنة (تُحفظ مشفّرة)</label>
                    <textarea name="chronic_diseases" rows="2" class="form-control form-control-sm"
                              placeholder="مثال: سكري، ضغط دم، ربو...">{{ old('chronic_diseases') }}</textarea>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">اسم جهة اتصال الطوارئ</label>
                    <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">رقم جهة اتصال الطوارئ</label>
                    <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}" class="form-control form-control-sm" dir="ltr">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="verify_phone_now" value="1" id="verify_phone_now" checked>
                        <label class="form-check-label fw-bold text-success" for="verify_phone_now">
                            توثيق رقم هاتف المريض حضورياً لتفعيل استعادة OTP
                        </label>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="bi bi-check2-circle me-1"></i> إنشاء الملف وتوليد MRN وبطاقة QR
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection