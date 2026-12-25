<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\MedicalVisit;
use App\Models\Medication;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HealthAuthorityController extends Controller
{
    public function dashboard(): View
    {
        $totalPatients = Patient::count();
        $totalVisits = MedicalVisit::count();
        $emergencyVisits = MedicalVisit::where('visit_type', 'emergency')->count();
        $activeFacilities = Facility::where('is_active', true)->count();

        // توزيع الزيارات حسب التصنيف المرضي (بدون أي بيانات شخصية)
        $visitsByCategory = MedicalVisit::select('diagnosis_category', DB::raw('COUNT(*) as total'))
            ->whereNotNull('diagnosis_category')
            ->groupBy('diagnosis_category')
            ->orderByDesc('total')
            ->get();

        // توزيع الزيارات حسب المحافظة
        $visitsByGovernorate = MedicalVisit::join('facilities', 'medical_visits.facility_id', '=', 'facilities.id')
            ->select('facilities.governorate', DB::raw('COUNT(medical_visits.id) as total'))
            ->groupBy('facilities.governorate')
            ->orderByDesc('total')
            ->get();

        // قائمة الأدوية مرتبة بالأولوية (الأدوية المنقطعة والشحيحة أولاً)
        $medications = Medication::orderByRaw("FIELD(availability_status, 'out_of_stock', 'low_stock', 'available')")
            ->orderBy('name')
            ->get();

        $outOfStockCount = $medications->where('availability_status', 'out_of_stock')->count();
        $lowStockCount = $medications->where('availability_status', 'low_stock')->count();

        return view('health.dashboard', compact(
            'totalPatients',
            'totalVisits',
            'emergencyVisits',
            'activeFacilities',
            'visitsByCategory',
            'visitsByGovernorate',
            'medications',
            'outOfStockCount',
            'lowStockCount'
        ));
    }
}