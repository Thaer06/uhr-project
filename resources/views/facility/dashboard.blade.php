@extends('layouts.app')
@section('title', 'لوحة مدير المنشأة - UHR')

@section('content')
{{-- رأس المنشأة والإحصائيات --}}
<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="card shadow-sm p-3 h-100">
            <div class="text-muted small">المنشأة الصحية</div>
            <h5 class="fw-bold text-primary mb-1">{{ $facility->name }}</h5>
            <div class="small text-secondary">{{ $facility->governorate }} - {{ $facility->address }}</div>
        </div>
    </div>
    <div class="col-md-2 col-4">
        <div class="card shadow-sm p-3 text-center h-100">
            <div class="text-muted small">أطباء المنشأة</div>
            <div class="fs-2 fw-bold text-primary">{{ $doctors->count() }}</div>
        </div>
    </div>
    <div class="col-md-2 col-4">
        <div class="card shadow-sm p-3 text-center h-100">
            <div class="text-muted small">إجمالي الزيارات</div>
            <div class="fs-2 fw-bold text-success">{{ $visitsCount }}</div>
        </div>
    </div>
    <div class="col-md-3 col-4">
        <div class="card shadow-sm p-3 text-center h-100">
            <div class="text-muted small">تنبيهات تجاوز الطوارئ</div>
            <div class="fs-2 fw-bold text-danger">{{ $emergencyAlerts->count() }}</div>
        </div>
    </div>
</div>

{{-- صندوق تنبيهات تجاوز الطوارئ للمراجعة والمساءلة --}}
@if ($emergencyAlerts->isNotEmpty())
    <div class="card shadow-sm border-danger border-2 mb-4">
        <div class="card-header bg-danger text-white fw-bold">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            تنبيه رقابي: حالات دخول طوارئ (Emergency Override) تحتاج للمراجعة
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>الوقت</th>
                            <th>الطبيب</th>
                            <th>المريض</th>
                            <th>المبرّر المسجّل</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($emergencyAlerts as $alert)
                            <tr>
                                <td>{{ $alert->created_at->format('Y-m-d H:i') }}</td>
                                <td class="fw-bold">{{ $alert->user?->name ?? '-' }}</td>
                                <td>{{ $alert->patient?->user?->name ?? '-' }}</td>
                                <td class="text-danger fw-bold">{{ $alert->new_values['reason'] ?? 'لم يُذكر سبب' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

<div class="card shadow-sm p-4">
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-doctors" type="button">
                <i class="bi bi-people-fill me-1"></i> إدارة الأطباء
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-meds" type="button">
                <i class="bi bi-capsule me-1"></i> تحديث توفر الأدوية
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-logs" type="button">
                <i class="bi bi-shield-check me-1"></i> سجل تدقيق المنشأة
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- 1. إدارة الأطباء --}}
        <div class="tab-pane fade show active" id="tab-doctors">
            @if ($errors->any())
                <div class="alert alert-danger small">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('facility.doctors.store') }}" class="row g-2 bg-light p-3 rounded border mb-4">
                @csrf
                <div class="col-12 fw-bold text-primary small mb-1">إضافة طبيب جديد للمنشأة:</div>
                <div class="col-md-3">
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="اسم الطبيب" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="national_id" class="form-control form-control-sm" placeholder="رقم الهوية" required>
                </div>
                <div class="col-md-3">
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="البريد الإلكتروني" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="specialization" class="form-control form-control-sm" placeholder="التخصص" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="license_number" class="form-control form-control-sm" placeholder="رقم الترخيص" required>
                </div>
                <div class="col-md-3">
                    <input type="text" name="phone" class="form-control form-control-sm" placeholder="رقم الجوال">
                </div>
                <div class="col-md-3">
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="كلمة المرور (8+ خانات)" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">إضافة الطبيب</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>الاسم</th>
                            <th>التخصص</th>
                            <th>الترخيص</th>
                            <th>البريد</th>
                            <th>الحالة</th>
                            <th>إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($doctors as $doc)
                            <tr>
                                <td class="fw-bold">{{ $doc->name }}</td>
                                <td>{{ $doc->specialization ?? '-' }}</td>
                                <td><code>{{ $doc->license_number ?? '-' }}</code></td>
                                <td>{{ $doc->email }}</td>
                                <td>
                                    <span class="badge {{ $doc->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $doc->is_active ? 'نشط' : 'معطّل' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('facility.doctors.toggle', $doc) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $doc->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} py-0">
                                            {{ $doc->is_active ? 'تعطيل' : 'تفعيل' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 2. تحديث توفر الأدوية --}}
        <div class="tab-pane fade" id="tab-meds">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>الدواء</th>
                            <th>التصنيف</th>
                            <th>الحالة الحالية</th>
                            <th>تحديث الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($medications as $med)
                            <tr>
                                <td class="fw-bold">{{ $med->name }}</td>
                                <td>{{ $med->category ?? '-' }}</td>
                                <td>
                                    @if ($med->availability_status === 'available')
                                        <span class="badge bg-success">متوفر</span>
                                    @elseif ($med->availability_status === 'low_stock')
                                        <span class="badge bg-warning text-dark">شحيح</span>
                                    @else
                                        <span class="badge bg-danger">غير متوفر</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('facility.medications.update', $med) }}" class="d-flex gap-2">
                                        @csrf
                                        @method('PUT')
                                        <select name="availability_status" class="form-select form-select-sm" style="max-width: 150px;">
                                            <option value="available" @selected($med->availability_status === 'available')>متوفر</option>
                                            <option value="low_stock" @selected($med->availability_status === 'low_stock')>شحيح</option>
                                            <option value="out_of_stock" @selected($med->availability_status === 'out_of_stock')>غير متوفر</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">حفظ</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 3. سجل تدقيق المنشأة --}}
        <div class="tab-pane fade" id="tab-logs">
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>الوقت</th>
                            <th>المستخدم</th>
                            <th>المريض</th>
                            <th>الإجراء</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($auditLogs as $log)
                            <tr class="{{ $log->action === 'emergency_override_access' ? 'table-danger' : '' }}">
                                <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->user?->name ?? 'زائر' }}</td>
                                <td>{{ $log->patient?->user?->name ?? '-' }}</td>
                                <td>{{ $log->action }}</td>
                                <td><code>{{ $log->ip_address }}</code></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">لا توجد سجلات بعد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection