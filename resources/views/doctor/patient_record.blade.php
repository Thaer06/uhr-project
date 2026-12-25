@extends('layouts.app')
@section('title', 'السجل الطبي للمريض - UHR')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('doctor.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-right"></i> العودة للوحة الطبيب
    </a>
    <span class="badge bg-success px-3 py-2">
        <i class="bi bi-unlock-fill me-1"></i>
        صلاحية نشطة ({{ $permission->access_method === 'emergency_override' ? 'تجاوز طوارئ' : 'تحقق PIN' }})
        حتى {{ $permission->expires_at?->format('Y-m-d H:i') }}
    </span>
</div>

{{-- بطاقة ملخص المريض --}}
<div class="card shadow-sm p-4 mb-4">
    <div class="row align-items-center g-3">
        <div class="col-md-9">
            <h4 class="fw-bold text-primary mb-1">{{ $patient->user->name }}</h4>
            <div class="text-muted small mb-2">
                رقم الهوية: <strong>{{ $patient->user->national_id }}</strong> |
                الجوال: {{ $patient->user->phone ?? '-' }} |
                المحافظة: {{ $patient->governorate ?? '-' }} |
                تاريخ الميلاد: {{ $patient->date_of_birth?->format('Y-m-d') ?? '-' }}
            </div>
            <div class="row g-2 small">
                <div class="col-md-6">
                    <div class="alert alert-danger py-2 mb-0">
                        <strong>الحساسية:</strong> {{ $patient->allergies ?: 'لا توجد حساسية مسجلة' }}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="alert alert-warning py-2 mb-0">
                        <strong>الأمراض المزمنة:</strong> {{ $patient->chronic_diseases ?: 'لا توجد أمراض مزمنة مسجلة' }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 text-center">
            <div class="bg-danger text-white rounded p-3">
                <div class="small">فصيلة الدم</div>
                <div class="fs-2 fw-bold" dir="ltr">{{ $patient->blood_type ?? '?' }}</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- نموذج إضافة زيارة ووصفة جديدة --}}
    <div class="col-lg-5">
        <div class="card shadow-sm p-4">
            <h5 class="fw-bold text-primary mb-3">
                <i class="bi bi-plus-circle-fill me-1"></i> تسجيل زيارة طبية جديدة
            </h5>

            @if ($errors->any())
                <div class="alert alert-danger small">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('doctor.patients.visits.store', $patient) }}">
                @csrf
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">نوع الزيارة</label>
                        <select name="visit_type" class="form-select form-select-sm" required>
                            <option value="outpatient">عيادة خارجية</option>
                            <option value="emergency">طوارئ</option>
                            <option value="follow_up">متابعة</option>
                            <option value="inpatient">مبيت</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">التصنيف العام (للإحصائيات)</label>
                        <select name="diagnosis_category" class="form-select form-select-sm" required>
                            <option value="أمراض مزمنة - سكري وضغط">أمراض مزمنة - سكري وضغط</option>
                            <option value="التهابات تنفسية">التهابات تنفسية</option>
                            <option value="إصابات وطوارئ">إصابات وطوارئ</option>
                            <option value="أمراض معدية وهضمية">أمراض معدية وهضمية</option>
                            <option value="رعاية أمومة وأطفال">رعاية أمومة وأطفال</option>
                            <option value="أخرى">أخرى</option>
                        </select>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">التشخيص التفصيلي (يُخزّن مشفّراً)</label>
                    <textarea name="diagnosis" rows="2" class="form-control form-control-sm" required>{{ old('diagnosis') }}</textarea>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">الأعراض</label>
                    <input type="text" name="symptoms" class="form-control form-control-sm" value="{{ old('symptoms') }}">
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">خطة العلاج</label>
                    <textarea name="treatment_plan" rows="2" class="form-control form-control-sm">{{ old('treatment_plan') }}</textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">ملاحظات الطبيب</label>
                    <input type="text" name="clinical_notes" class="form-control form-control-sm" value="{{ old('clinical_notes') }}">
                </div>

                <hr>
                <h6 class="fw-bold text-secondary small mb-2">
                    <i class="bi bi-capsule me-1"></i> وصفة دوائية مرافقة (اختياري)
                </h6>

                <div class="mb-2">
                    <select name="medication_id" class="form-select form-select-sm">
                        <option value="">-- بدون دواء --</option>
                        @foreach ($medications as $med)
                            <option value="{{ $med->id }}">
                                {{ $med->name }}
                                ({{ match($med->availability_status) {
                                    'available' => 'متوفر',
                                    'low_stock' => 'شحيح',
                                    default => 'غير متوفر',
                                } }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <input type="text" name="dosage" class="form-control form-control-sm" placeholder="الجرعة (500 ملغ)" value="{{ old('dosage') }}">
                    </div>
                    <div class="col-4">
                        <input type="text" name="frequency" class="form-control form-control-sm" placeholder="التكرار (مرتين)" value="{{ old('frequency') }}">
                    </div>
                    <div class="col-4">
                        <input type="text" name="duration" class="form-control form-control-sm" placeholder="المدة (7 أيام)" value="{{ old('duration') }}">
                    </div>
                </div>

                <div class="mb-3">
                    <input type="text" name="instructions" class="form-control form-control-sm" placeholder="تعليمات إضافية للدواء..." value="{{ old('instructions') }}">
                </div>

                <button type="submit" class="btn btn-primary w-100 fw-bold">حفظ الزيارة في السجل الموحد</button>
            </form>
        </div>
    </div>

    {{-- سجل الزيارات الكامل للمريض عبر كل المنشآت --}}
    <div class="col-lg-7">
        <div class="card shadow-sm p-4">
            <h5 class="fw-bold text-primary mb-3">
                <i class="bi bi-journal-medical me-1"></i> التاريخ المرضي الكامل ({{ $visits->count() }})
            </h5>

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
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted small">{{ $visit->visit_date->format('Y-m-d H:i') }}</span>
                            @if ($visit->doctor_id === auth()->id())
                                <form method="POST" action="{{ route('doctor.visits.destroy', $visit) }}" onsubmit="return confirm('هل أنت متأكد من أرشفة هذه الزيارة؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-1" title="حذف منطقي">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="small">
                        <p class="mb-1"><strong>التصنيف العام:</strong> {{ $visit->diagnosis_category ?? '-' }}</p>
                        <p class="mb-1"><strong>التشخيص:</strong> {{ $visit->diagnosis }}</p>
                        @if ($visit->symptoms)
                            <p class="mb-1"><strong>الأعراض:</strong> {{ $visit->symptoms }}</p>
                        @endif
                        @if ($visit->treatment_plan)
                            <p class="mb-1"><strong>خطة العلاج:</strong> {{ $visit->treatment_plan }}</p>
                        @endif
                        @if ($visit->clinical_notes)
                            <p class="mb-1 text-secondary"><strong>ملاحظات:</strong> {{ $visit->clinical_notes }}</p>
                        @endif
                    </div>

                    @if ($visit->prescriptions->isNotEmpty())
                        <hr class="my-2">
                        <div class="small fw-bold text-primary mb-1">الوصفات المصروفة:</div>
                        <ul class="small mb-0">
                            @foreach ($visit->prescriptions as $rx)
                                <li>
                                    <strong>{{ $rx->medication?->name }}</strong>
                                    ({{ $rx->dosage }} - {{ $rx->frequency }} لمدة {{ $rx->duration }})
                                    @if ($rx->medication?->availability_status === 'out_of_stock')
                                        <span class="badge bg-danger">غير متوفر</span>
                                    @elseif ($rx->medication?->availability_status === 'low_stock')
                                        <span class="badge bg-warning text-dark">شحيح</span>
                                    @else
                                        <span class="badge bg-success">متوفر</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <div class="alert alert-info mb-0">لا توجد زيارات سابقة لهذا المريض.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection