@extends('layouts.app')
@section('title', 'ملفي الصحي الموحد - UHR')

@section('content')
{{-- صف الإحصائيات السريعة --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">فصيلة الدم</div>
            <div class="fs-3 fw-bold text-danger">{{ $patient->blood_type ?? 'غير محدد' }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">الزيارات المسجلة</div>
            <div class="fs-3 fw-bold text-primary">{{ $visits->count() }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">صلاحيات أطباء نشطة</div>
            <div class="fs-3 fw-bold text-success">{{ $activePermissionsCount }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">بطاقة الطوارئ العامة</div>
            <div class="mt-1">
                @if ($patient->show_emergency_card)
                    <span class="badge bg-success px-3 py-2">مفعّلة</span>
                @else
                    <span class="badge bg-secondary px-3 py-2">مخفية</span>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- العمود الجانبي: بطاقة QR الثابت --}}
    <div class="col-lg-4">
        <div class="card shadow-sm p-4 text-center h-100">
            <h5 class="fw-bold text-primary mb-1">
                <i class="bi bi-qr-code-scan me-1"></i> رمز الـ QR الثابت
            </h5>
            <p class="text-muted small mb-3">امسح الرمز في الطوارئ أو اعرضه للطبيب للوصول السريع لملفك</p>

            <div class="d-flex justify-content-center my-2">
                <div id="patient-qr" class="p-3 bg-white border rounded shadow-sm"></div>
            </div>

            <div class="mt-3 text-start bg-light p-2 rounded border">
                <div class="small text-muted">المعرّف الفريد (UUID):</div>
                <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                    <code id="patient-uuid" class="small text-break">{{ $patient->uuid }}</code>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyUuid()">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
            </div>

            <div class="d-grid gap-2 mt-3">
                <a href="{{ route('emergency.card', $patient->uuid) }}" target="_blank" class="btn btn-danger fw-bold">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> معاينة بطاقة الطوارئ
                </a>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> طباعة البطاقة
                </button>
            </div>
        </div>
    </div>

    {{-- العمود الرئيسي: التبويبات --}}
    <div class="col-lg-8">
        <div class="card shadow-sm p-4">
            <ul class="nav nav-tabs mb-4" id="patientTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-visits" type="button">
                        <i class="bi bi-journal-medical me-1"></i> الزيارات والوصفات
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-profile" type="button">
                        <i class="bi bi-person-vcard me-1"></i> بياناتي والطوارئ
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-access" type="button">
                        <i class="bi bi-key me-1"></i> الصلاحيات والـ PIN
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-audit" type="button">
                        <i class="bi bi-shield-check me-1"></i> سجل التدقيق
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                {{-- 1. تبويب الزيارات والوصفات --}}
                <div class="tab-pane fade show active" id="tab-visits">
                    @forelse ($visits as $visit)
                        <div class="border rounded p-3 mb-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <div>
                                    <span class="badge bg-primary">
                                        {{ match($visit->visit_type) {
                                            'emergency' => 'طوارئ',
                                            'follow_up' => 'متابعة',
                                            'inpatient' => 'مبيت',
                                            default => 'عيادة خارجية',
                                        } }}
                                    </span>
                                    <strong class="ms-1">{{ $visit->facility?->name ?? 'منشأة غير محددة' }}</strong>
                                    <span class="text-muted small">- {{ $visit->doctor?->name ?? 'طبيب' }}</span>
                                </div>
                                <span class="text-muted small">
                                    <i class="bi bi-calendar3"></i> {{ $visit->visit_date->format('Y-m-d H:i') }}
                                </span>
                            </div>

                            <div class="small">
                                <p class="mb-1"><strong>التصنيف العام:</strong> {{ $visit->diagnosis_category ?? '-' }}</p>
                                <p class="mb-1"><strong>التشخيص (مشفّر):</strong> {{ $visit->diagnosis }}</p>
                                @if ($visit->symptoms)
                                    <p class="mb-1"><strong>الأعراض:</strong> {{ $visit->symptoms }}</p>
                                @endif
                                @if ($visit->treatment_plan)
                                    <p class="mb-1"><strong>خطة العلاج:</strong> {{ $visit->treatment_plan }}</p>
                                @endif
                                @if ($visit->clinical_notes)
                                    <p class="mb-1 text-secondary"><strong>ملاحظات الطبيب:</strong> {{ $visit->clinical_notes }}</p>
                                @endif
                            </div>

                            @if ($visit->prescriptions->isNotEmpty())
                                <hr class="my-2">
                                <div class="small fw-bold text-primary mb-2">
                                    <i class="bi bi-capsule me-1"></i> الوصفات الطبية:
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered bg-white mb-0 small">
                                        <thead class="table-light">
                                            <tr>
                                                <th>الدواء</th>
                                                <th>الجرعة والتكرار</th>
                                                <th>المدة</th>
                                                <th>توفر الدواء</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($visit->prescriptions as $rx)
                                                <tr>
                                                    <td>{{ $rx->medication?->name }}</td>
                                                    <td>{{ $rx->dosage }} - {{ $rx->frequency }}</td>
                                                    <td>{{ $rx->duration }}</td>
                                                    <td>
                                                        @php $avail = $rx->medication?->availability_status; @endphp
                                                        @if ($avail === 'available')
                                                            <span class="badge bg-success">متوفر</span>
                                                        @elseif ($avail === 'low_stock')
                                                            <span class="badge bg-warning text-dark">شحيح</span>
                                                        @else
                                                            <span class="badge bg-danger">غير متوفر</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="alert alert-info mb-0">لا توجد زيارات طبية مسجلة في ملفك حتى الآن.</div>
                    @endforelse
                </div>

                {{-- 2. تبويب البيانات الطبية وبطاقة الطوارئ --}}
                <div class="tab-pane fade" id="tab-profile">
                    @if ($errors->any())
                        <div class="alert alert-danger small">{{ $errors->first() }}</div>
                    @endif
                    <form method="POST" action="{{ route('patient.profile.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">فصيلة الدم</label>
                                <select name="blood_type" class="form-select">
                                    <option value="">غير معروف</option>
                                    @foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $type)
                                        <option value="{{ $type }}" @selected($patient->blood_type === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">تاريخ الميلاد</label>
                                <input type="date" name="date_of_birth" class="form-control" value="{{ $patient->date_of_birth?->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">الجنس</label>
                                <select name="gender" class="form-select">
                                    <option value="male" @selected($patient->gender === 'male')>ذكر</option>
                                    <option value="female" @selected($patient->gender === 'female')>أنثى</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">المحافظة</label>
                                <select name="governorate" class="form-select" required>
                                    @foreach (['شمال غزة', 'غزة', 'الوسطى', 'خانيونس', 'رفح'] as $gov)
                                        <option value="{{ $gov }}" @selected($patient->governorate === $gov)>{{ $gov }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">اسم جهة اتصال الطوارئ</label>
                                <input type="text" name="emergency_contact_name" class="form-control" value="{{ $patient->emergency_contact_name }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">جوال الطوارئ</label>
                                <input type="text" name="emergency_contact_phone" class="form-control" value="{{ $patient->emergency_contact_phone }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-danger">الحساسية (تُخزّن مشفّرة وتظهر في بطاقة الطوارئ)</label>
                                <textarea name="allergies" rows="2" class="form-control">{{ $patient->allergies }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">الأمراض المزمنة (تُخزّن مشفّرة)</label>
                                <textarea name="chronic_diseases" rows="2" class="form-control">{{ $patient->chronic_diseases }}</textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="show_emergency_card" value="1" id="showEmergency" @checked($patient->show_emergency_card)>
                                    <label class="form-check-label small" for="showEmergency">
                                        السماح بعرض بطاقة الطوارئ المختصرة عند مسح رمز QR دون تسجيل دخول
                                    </label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary fw-bold mt-3">حفظ التعديلات</button>
                    </form>
                </div>

                {{-- 3. تبويب الصلاحيات ورمز الـ PIN --}}
                <div class="tab-pane fade" id="tab-access">
                    <h6 class="fw-bold text-primary mb-2">تغيير رمز الوصول السريع (PIN)</h6>
                    <form method="POST" action="{{ route('patient.pin.update') }}" class="row g-2 align-items-end mb-4">
                        @csrf
                        @method('PUT')
                        <div class="col-md-4">
                            <label class="form-label small">الرمز الجديد (4 أرقام)</label>
                            <input type="password" name="access_pin" maxlength="4" class="form-control" required placeholder="••••">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">تأكيد الرمز</label>
                            <input type="password" name="access_pin_confirmation" maxlength="4" class="form-control" required placeholder="••••">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary w-100">تحديث الـ PIN</button>
                        </div>
                    </form>

                    <hr>
                    <h6 class="fw-bold text-primary mb-2">الأطباء المصرح لهم بالوصول لملفك</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th>الطبيب</th>
                                    <th>المنشأة</th>
                                    <th>طريقة الدخول</th>
                                    <th>الحالة</th>
                                    <th>ينتهي في</th>
                                    <th>إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($permissions as $perm)
                                    <tr>
                                        <td>{{ $perm->doctor?->name ?? '-' }}</td>
                                        <td>{{ $perm->facility?->name ?? '-' }}</td>
                                        <td>{{ $perm->access_method }}</td>
                                        <td>
                                            @if ($perm->isActive())
                                                <span class="badge bg-success">نشط</span>
                                            @elseif ($perm->status === 'revoked')
                                                <span class="badge bg-danger">مسحوب</span>
                                            @else
                                                <span class="badge bg-secondary">منتهي</span>
                                            @endif
                                        </td>
                                        <td>{{ $perm->expires_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                        <td>
                                            @if ($perm->isActive())
                                                <form method="POST" action="{{ route('patient.permissions.revoke', $perm) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0">سحب</button>
                                                </form>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">لا توجد صلاحيات ممنوحة حالياً.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 4. تبويب سجل التدقيق --}}
                <div class="tab-pane fade" id="tab-audit">
                    <p class="small text-muted">كل عملية عرض أو تعديل أو مسح لبطاقة الطوارئ تُسجل هنا تلقائياً:</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th>الوقت</th>
                                    <th>الجهة / المستخدم</th>
                                    <th>الحدث</th>
                                    <th>عنوان IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($auditLogs as $log)
                                    <tr>
                                        <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            {{ $log->user?->name ?? 'زائر عبر QR الطوارئ' }}
                                            @if ($log->facility)
                                                <div class="text-muted" style="font-size: 0.75rem;">{{ $log->facility->name }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            {{ match($log->action) {
                                                'viewed_emergency_card' => 'عرض بطاقة الطوارئ (QR)',
                                                'viewed_record' => 'الاطلاع على السجل الكامل',
                                                'created_visit' => 'إضافة زيارة طبية جديدة',
                                                'updated_profile' => 'تحديث بيانات الملف',
                                                'updated_pin' => 'تغيير رمز الـ PIN',
                                                'revoked_access' => 'سحب صلاحية طبيب',
                                                default => $log->action,
                                            } }}
                                        </td>
                                        <td><code>{{ $log->ip_address }}</code></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">لا توجد سجلات بعد.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById("patient-qr"), {
        text: "{{ route('emergency.card', $patient->uuid) }}",
        width: 170,
        height: 170,
        correctLevel: QRCode.CorrectLevel.M
    });

    function copyUuid() {
        const text = document.getElementById('patient-uuid').innerText;
        navigator.clipboard.writeText(text).then(() => {
            alert('تم نسخ المعرّف (UUID) بنجاح!');
        });
    }
</script>
@endpush