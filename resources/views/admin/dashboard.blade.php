@extends('layouts.app')
@section('title', 'لوحة مدير النظام العام - UHR')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">المنشآت</div>
            <div class="fs-2 fw-bold text-primary">{{ $stats['facilities'] }}</div>
        </div>
    </div>
    <div class="col-md col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">المستخدمون</div>
            <div class="fs-2 fw-bold text-dark">{{ $stats['users'] }}</div>
        </div>
    </div>
    <div class="col-md col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">المرضى</div>
            <div class="fs-2 fw-bold text-success">{{ $stats['patients'] }}</div>
        </div>
    </div>
    <div class="col-md col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">الزيارات</div>
            <div class="fs-2 fw-bold text-info">{{ $stats['visits'] }}</div>
        </div>
    </div>
    <div class="col-md col-12">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">سجلات التدقيق</div>
            <div class="fs-2 fw-bold text-danger">{{ $stats['logs'] }}</div>
        </div>
    </div>
</div>

<div class="card shadow-sm p-4">
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-facilities" type="button">
                <i class="bi bi-hospital me-1"></i> المنشآت الصحية
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-users" type="button">
                <i class="bi bi-people me-1"></i> جميع المستخدمين
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-audit" type="button">
                <i class="bi bi-shield-exclamation me-1"></i> سجل التدقيق الشامل
            </button>
        </li>
    </ul>

    <div class="tab-content">
        {{-- 1. المنشآت --}}
        <div class="tab-pane fade show active" id="tab-facilities">
            <form method="POST" action="{{ route('admin.facilities.store') }}" class="row g-2 bg-light p-3 rounded border mb-4">
                @csrf
                <div class="col-12 fw-bold text-primary small mb-1">إضافة منشأة صحية جديدة:</div>
                <div class="col-md-3">
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="اسم المنشأة" required>
                </div>
                <div class="col-md-2">
                    <select name="type" class="form-select form-select-sm" required>
                        <option value="hospital">مستشفى</option>
                        <option value="clinic">عيادة</option>
                        <option value="medical_point">نقطة طبية</option>
                        <option value="pharmacy">صيدلية</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="governorate" class="form-select form-select-sm" required>
                        <option value="شمال غزة">شمال غزة</option>
                        <option value="غزة" selected>غزة</option>
                        <option value="الوسطى">الوسطى</option>
                        <option value="خانيونس">خانيونس</option>
                        <option value="رفح">رفح</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="address" class="form-control form-control-sm" placeholder="العنوان">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">إضافة</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>المنشأة</th>
                            <th>النوع</th>
                            <th>المحافظة</th>
                            <th>الكادر</th>
                            <th>الحالة</th>
                            <th>إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($facilities as $fac)
                            <tr>
                                <td class="fw-bold">{{ $fac->name }}</td>
                                <td>{{ $fac->type }}</td>
                                <td>{{ $fac->governorate }}</td>
                                <td>{{ $fac->users_count }}</td>
                                <td>
                                    <span class="badge {{ $fac->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $fac->is_active ? 'نشطة' : 'معطّلة' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.facilities.toggle', $fac) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $fac->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} py-0">
                                            {{ $fac->is_active ? 'تعطيل' : 'تفعيل' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 2. المستخدمون --}}
        <div class="tab-pane fade" id="tab-users">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>الاسم</th>
                            <th>البريد</th>
                            <th>الدور</th>
                            <th>المنشأة</th>
                            <th>الحالة</th>
                            <th>إجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td class="fw-bold">{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td><span class="badge bg-info text-dark">{{ $u->role }}</span></td>
                                <td>{{ $u->facility?->name ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $u->is_active ? 'نشط' : 'معطّل' }}
                                    </span>
                                </td>
                                <td>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} py-0">
                                                {{ $u->is_active ? 'تعطيل' : 'تفعيل' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted">أنت</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 3. سجل التدقيق الشامل --}}
        <div class="tab-pane fade" id="tab-audit">
            <div class="table-responsive">
                <table class="table table-sm table-striped align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>الوقت</th>
                            <th>المستخدم</th>
                            <th>المنشأة</th>
                            <th>المريض</th>
                            <th>الحدث</th>
                            <th>التفاصيل / IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($auditLogs as $log)
                            <tr class="{{ $log->action === 'emergency_override_access' ? 'table-danger' : '' }}">
                                <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->user?->name ?? 'زائر QR' }}</td>
                                <td>{{ $log->facility?->name ?? '-' }}</td>
                                <td>{{ $log->patient?->user?->name ?? '-' }}</td>
                                <td class="fw-bold">{{ $log->action }}</td>
                                <td>
                                    @if (!empty($log->new_values['reason']))
                                        <div class="text-danger fw-bold">السبب: {{ $log->new_values['reason'] }}</div>
                                    @endif
                                    <code>{{ $log->ip_address }}</code>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection