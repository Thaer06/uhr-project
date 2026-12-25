@extends('layouts.app')
@section('title', 'لوحة الطبيب - UHR')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm p-3">
            <div class="text-muted small">المنشأة الصحية</div>
            <div class="fs-5 fw-bold text-primary">{{ $doctor->facility?->name ?? 'غير محدد' }}</div>
            <div class="small text-secondary">{{ $doctor->specialization ?? 'طبيب عام' }} | ترخيص: {{ $doctor->license_number ?? '-' }}</div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">ملفات المرضى المفتوحة حالياً</div>
            <div class="fs-2 fw-bold text-success">{{ $activePermissions->count() }}</div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">إجمالي الزيارات التي سجلتها</div>
            <div class="fs-2 fw-bold text-primary">{{ $totalVisitsCount }}</div>
        </div>
    </div>
</div>

{{-- صندوق البحث عن مريض --}}
<div class="card shadow-sm p-4 mb-4 border-start border-primary border-4">
    <h5 class="fw-bold text-primary mb-2">
        <i class="bi bi-search me-1"></i> فتح ملف مريض جديد
    </h5>
    <p class="text-muted small mb-3">أدخل رقم هوية المريض (مثل: <code>401234567</code> أو <code>402345678</code>) أو الصق رمز الـ <code>UUID</code> الممسوح من بطاقة QR:</p>

    <form method="POST" action="{{ route('doctor.patients.search') }}" class="row g-2">
        @csrf
        <div class="col-md-9">
            <input type="text" name="query" class="form-control form-control-lg" value="{{ old('query') }}" required placeholder="رقم الهوية أو UUID...">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary btn-lg w-100 fw-bold">
                <i class="bi bi-folder2-open me-1"></i> بحث وفتح
            </button>
        </div>
    </form>
</div>

<div class="row g-4">
    {{-- المرضى المصرح للطبيب بالوصول لملفاتهم حالياً --}}
    <div class="col-lg-6">
        <div class="card shadow-sm p-4 h-100">
            <h5 class="fw-bold text-success mb-3">
                <i class="bi bi-shield-check me-1"></i> ملفات مصرح لك بفتحها حالياً
            </h5>
            @forelse ($activePermissions as $perm)
                <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-2 bg-light">
                    <div>
                        <div class="fw-bold">{{ $perm->patient->user->name }}</div>
                        <div class="small text-muted">
                            هوية: {{ $perm->patient->user->national_id }} |
                            ينتهي: {{ $perm->expires_at?->format('Y-m-d H:i') ?? 'مفتوح' }}
                        </div>
                    </div>
                    <a href="{{ route('doctor.patients.show', $perm->patient) }}" class="btn btn-success btn-sm fw-bold">
                        فتح السجل
                    </a>
                </div>
            @empty
                <p class="text-muted small mb-0">لا توجد صلاحيات نشطة حالياً. ابحث عن مريض بالأعلى للتحقق برمز الـ PIN.</p>
            @endforelse
        </div>
    </div>

    {{-- آخر الزيارات التي سجلها الطبيب --}}
    <div class="col-lg-6">
        <div class="card shadow-sm p-4 h-100">
            <h5 class="fw-bold text-primary mb-3">
                <i class="bi bi-clock-history me-1"></i> آخر الزيارات التي سجلتها
            </h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>المريض</th>
                            <th>التصنيف</th>
                            <th>النوع</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentVisits as $visit)
                            <tr>
                                <td class="fw-bold">{{ $visit->patient->user->name }}</td>
                                <td>{{ $visit->diagnosis_category ?? '-' }}</td>
                                <td>
                                    <span class="badge bg-secondary">
                                        {{ match($visit->visit_type) {
                                            'emergency' => 'طوارئ',
                                            'follow_up' => 'متابعة',
                                            'inpatient' => 'مبيت',
                                            default => 'عيادة',
                                        } }}
                                    </span>
                                </td>
                                <td>{{ $visit->visit_date->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">لم تسجل أي زيارات بعد.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection