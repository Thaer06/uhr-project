<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MedicalVisit;
use App\Models\Medication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityAdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404, 'حسابك غير مرتبط بمنشأة صحية.');

        $doctors = User::where('facility_id', $facility->id)
            ->where('role', 'doctor')
            ->latest()
            ->get();

        $visitsCount = MedicalVisit::where('facility_id', $facility->id)->count();

        // رصد حالات تجاوز الطوارئ داخل هذه المنشأة للمساءلة والمراجعة
        $emergencyAlerts = AuditLog::where('facility_id', $facility->id)
            ->where('action', 'emergency_override_access')
            ->with(['user', 'patient.user'])
            ->latest()
            ->take(10)
            ->get();

        $auditLogs = AuditLog::where('facility_id', $facility->id)
            ->with(['user', 'patient.user'])
            ->latest()
            ->take(25)
            ->get();

        $medications = Medication::orderBy('name')->get();

        return view('facility.dashboard', compact(
            'facility',
            'doctors',
            'visitsCount',
            'emergencyAlerts',
            'auditLogs',
            'medications'
        ));
    }

    public function storeDoctor(Request $request): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'max:20', 'unique:users,national_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'specialization' => ['required', 'string', 'max:100'],
            'license_number' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'national_id.unique' => 'رقم الهوية مسجل مسبقاً.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
        ]);

        User::create([
            ...$validated,
            'role' => 'doctor',
            'facility_id' => $facility->id,
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة الطبيب إلى المنشأة بنجاح.');
    }

    public function toggleDoctor(Request $request, User $doctor): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility || $doctor->facility_id !== $facility->id || $doctor->role !== 'doctor', 403);

        $doctor->update(['is_active' => ! $doctor->is_active]);

        return back()->with('success', 'تم تحديث حالة حساب الطبيب بنجاح.');
    }

    public function updateMedication(Request $request, Medication $medication): RedirectResponse
    {
        $validated = $request->validate([
            'availability_status' => ['required', 'in:available,low_stock,out_of_stock'],
        ]);

        $medication->update($validated);

        return back()->with('success', 'تم تحديث حالة توفر الدواء (سينعكس فوراً لدى الأطباء والجهة الصحية).');
    }
}