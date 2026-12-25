@extends('layouts.app')
@section('title', 'لوحة الجهة الصحية - الإحصائيات المجمّعة')

@section('content')
<div class="alert alert-info d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-shield-lock-fill fs-5"></i>
    <div class="small">
        <strong>سياسة الخصوصية مفعّلة:</strong> جميع المؤشرات والرسوم البيانية في هذه اللوحة مجمّعة ومجهولة الهوية بالكامل ولا تكشف أي بيانات شخصية أو تشخيصات فردية للمرضى.
    </div>
</div>

{{-- بطاقات المؤشرات الرئيسية --}}
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">إجمالي الملفات الصحية</div>
            <div class="fs-2 fw-bold text-primary">{{ $totalPatients }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">إجمالي الزيارات (منها {{ $emergencyVisits }} طوارئ)</div>
            <div class="fs-2 fw-bold text-success">{{ $totalVisits }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">أدوية منقطعة / شحيحة</div>
            <div class="fs-2 fw-bold text-danger">{{ $outOfStockCount }} / {{ $lowStockCount }}</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card shadow-sm p-3 text-center">
            <div class="text-muted small">المنشآت الصحية النشطة</div>
            <div class="fs-2 fw-bold text-dark">{{ $activeFacilities }}</div>
        </div>
    </div>
</div>

{{-- الرسوم البيانية --}}
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm p-4 h-100">
            <h6 class="fw-bold text-primary mb-3">
                <i class="bi bi-pie-chart-fill me-1"></i> توزيع الحالات حسب التصنيف المرضي
            </h6>
            <canvas id="categoryChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm p-4 h-100">
            <h6 class="fw-bold text-primary mb-3">
                <i class="bi bi-bar-chart-fill me-1"></i> توزيع الزيارات الطبية حسب المحافظة
            </h6>
            <canvas id="governorateChart" height="220"></canvas>
        </div>
    </div>
</div>

{{-- مؤشر نقص الأدوية --}}
<div class="card shadow-sm p-4">
    <h5 class="fw-bold text-danger mb-3">
        <i class="bi bi-capsule-pill me-1"></i> مؤشر توفر ونقص الأدوية الأساسي
    </h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>اسم الدواء</th>
                    <th>الاسم العلمي</th>
                    <th>التصنيف</th>
                    <th>الشكل الدوائي</th>
                    <th>حالة التوفر</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($medications as $med)
                    <tr>
                        <td class="fw-bold">{{ $med->name }}</td>
                        <td>{{ $med->generic_name ?? '-' }}</td>
                        <td>{{ $med->category ?? '-' }}</td>
                        <td>{{ $med->dosage_form ?? '-' }}</td>
                        <td>
                            @if ($med->availability_status === 'out_of_stock')
                                <span class="badge bg-danger px-3 py-2">منقطع تماماً (نقص حاد)</span>
                            @elseif ($med->availability_status === 'low_stock')
                                <span class="badge bg-warning text-dark px-3 py-2">كمية شحيحة</span>
                            @else
                                <span class="badge bg-success px-3 py-2">متوفر</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const categoryLabels = @json($visitsByCategory->pluck('diagnosis_category'));
    const categoryCounts = @json($visitsByCategory->pluck('total'));

    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: categoryLabels,
            datasets: [{
                data: categoryCounts,
                backgroundColor: ['#0d6efd', '#dc3545', '#ffc107', '#198754', '#6f42c1', '#20c997']
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const govLabels = @json($visitsByGovernorate->pluck('governorate'));
    const govCounts = @json($visitsByGovernorate->pluck('total'));

    new Chart(document.getElementById('governorateChart'), {
        type: 'bar',
        data: {
            labels: govLabels,
            datasets: [{
                label: 'عدد الزيارات',
                data: govCounts,
                backgroundColor: '#0d6efd',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
            plugins: { legend: { display: false } }
        }
    });
</script>
@endpush