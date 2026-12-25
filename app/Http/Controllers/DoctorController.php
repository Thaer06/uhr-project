<?php

namespace App\Http\Controllers;

use App\Models\AccessPermission;
use App\Models\AuditLog;
use App\Models\MedicalVisit;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function dashboard(Request $request): View
    {
        $doctor = $request->user()->load('facility');

        $activePermissions = AccessPermission::where('doctor_id', $doctor->id)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with('patient.user')
            ->latest('granted_at')
            ->get();

        $recentVisits = MedicalVisit::where('doctor_id', $doctor->id)
            ->with(['patient.user', 'facility'])
            ->latest('visit_date')
            ->take(10)
            ->get();

        $totalVisitsCount = MedicalVisit::where('doctor_id', $doctor->id)->count();

        return view('doctor.dashboard', compact(
            'doctor',
            'activePermissions',
            'recentVisits',
            'totalVisitsCount'
        ));
    }

    public function searchPatient(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:100'],
        ], [
            'query.required' => 'يرجى إدخال رقم الهوية أو رمز الـ UUID للبحث.',
        ]);

        $term = trim($validated['query']);

        $patient = Patient::where('uuid', $term)
            ->orWhereHas('user', function ($q) use ($term) {
                $q->where('national_id', $term);
            })
            ->first();

        if (! $patient) {
            return back()->with('error', 'لم يتم العثور على مريض بهذا الرقم أو المعرّف.')->withInput();
        }

        return redirect()->route('doctor.patients.show', $patient);
    }

    public function showUnlock(Request $request, Patient $patient): View|RedirectResponse
    {
        if ($this->hasActivePermission($request->user()->id, $patient->id)) {
            return redirect()->route('doctor.patients.show', $patient);
        }

        $patient->load('user');

        return view('doctor.unlock', compact('patient'));
    }

    public function unlockWithPin(Request $request, Patient $patient): RedirectResponse
    {
        $validated = $request->validate([
            'access_pin' => ['required', 'digits:4'],
        ], [
            'access_pin.digits' => 'رمز الوصول السريع (PIN) يتكون من 4 أرقام.',
        ]);

        if (! $patient->access_pin || ! Hash::check($validated['access_pin'], $patient->access_pin)) {
            return back()->withErrors(['access_pin' => 'رمز الـ PIN غير صحيح.']);
        }

        $doctor = $request->user();

        $permission = AccessPermission::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'facility_id' => $doctor->facility_id,
            'access_method' => 'pin',
            'status' => 'approved',
            'granted_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        AuditLog::create([
            'user_id' => $doctor->id,
            'patient_id' => $patient->id,
            'facility_id' => $doctor->facility_id,
            'action' => 'granted_pin_access',
            'auditable_type' => get_class($permission),
            'auditable_id' => $permission->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('doctor.patients.show', $patient)
            ->with('success', 'تم التحقق من رمز الـ PIN ومنحك صلاحية الوصول للملف لمدة 24 ساعة.');
    }

    public function emergencyOverride(Request $request, Patient $patient): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'يرجى كتابة مبرّر حالة الطوارئ لتوثيقه في سجل التدقيق.',
            'reason.min' => 'يرجى توضيح سبب الطوارئ بشكل كافٍ (5 أحرف على الأقل).',
        ]);

        $doctor = $request->user();

        $permission = AccessPermission::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'facility_id' => $doctor->facility_id,
            'access_method' => 'emergency_override',
            'status' => 'approved',
            'granted_at' => now(),
            'expires_at' => now()->addHours(2),
        ]);

        AuditLog::create([
            'user_id' => $doctor->id,
            'patient_id' => $patient->id,
            'facility_id' => $doctor->facility_id,
            'action' => 'emergency_override_access',
            'auditable_type' => get_class($permission),
            'auditable_id' => $permission->id,
            'new_values' => ['reason' => $validated['reason']],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('doctor.patients.show', $patient)
            ->with('success', 'تم تفعيل دخول الطوارئ لمدة ساعتين وتوثيق العملية في سجل التدقيق.');
    }

    public function showPatient(Request $request, Patient $patient): View|RedirectResponse
    {
        $doctor = $request->user();

        $permission = $this->getActivePermission($doctor->id, $patient->id);
        if (! $permission) {
            return redirect()->route('doctor.patients.unlock', $patient);
        }

        $patient->load('user');

        $visits = $patient->medicalVisits()
            ->with(['doctor', 'facility', 'prescriptions.medication'])
            ->latest('visit_date')
            ->get();

        $medications = Medication::orderBy('name')->get();

        AuditLog::create([
            'user_id' => $doctor->id,
            'patient_id' => $patient->id,
            'facility_id' => $doctor->facility_id,
            'action' => 'viewed_record',
            'auditable_type' => get_class($patient),
            'auditable_id' => $patient->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return view('doctor.patient_record', compact('patient', 'visits', 'medications', 'permission'));
    }

    public function storeVisit(Request $request, Patient $patient): RedirectResponse
    {
        $doctor = $request->user();
        abort_if(! $this->hasActivePermission($doctor->id, $patient->id), 403, 'انتهت صلاحية الوصول لملف هذا المريض.');

        $validated = $request->validate([
            'visit_type' => ['required', 'in:outpatient,emergency,follow_up,inpatient'],
            'diagnosis_category' => ['required', 'string', 'max:100'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'symptoms' => ['nullable', 'string', 'max:2000'],
            'treatment_plan' => ['nullable', 'string', 'max:2000'],
            'clinical_notes' => ['nullable', 'string', 'max:2000'],
            'medication_id' => ['nullable', 'exists:medications,id'],
            'dosage' => ['required_with:medication_id', 'nullable', 'string', 'max:100'],
            'frequency' => ['required_with:medication_id', 'nullable', 'string', 'max:100'],
            'duration' => ['required_with:medication_id', 'nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:500'],
        ], [
            'diagnosis.required' => 'يرجى إدخال التشخيص الطبي.',
            'diagnosis_category.required' => 'يرجى اختيار التصنيف العام للتشخيص.',
            'dosage.required_with' => 'يرجى تحديد الجرعة عند اختيار دواء.',
            'frequency.required_with' => 'يرجى تحديد التكرار عند اختيار دواء.',
            'duration.required_with' => 'يرجى تحديد المدة عند اختيار دواء.',
        ]);

        DB::transaction(function () use ($validated, $patient, $doctor, $request) {
            $visit = MedicalVisit::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'facility_id' => $doctor->facility_id,
                'visit_date' => now(),
                'visit_type' => $validated['visit_type'],
                'diagnosis_category' => $validated['diagnosis_category'],
                'diagnosis' => $validated['diagnosis'],
                'symptoms' => $validated['symptoms'] ?? null,
                'treatment_plan' => $validated['treatment_plan'] ?? null,
                'clinical_notes' => $validated['clinical_notes'] ?? null,
            ]);

            if (! empty($validated['medication_id'])) {
                Prescription::create([
                    'medical_visit_id' => $visit->id,
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'medication_id' => $validated['medication_id'],
                    'dosage' => $validated['dosage'],
                    'frequency' => $validated['frequency'],
                    'duration' => $validated['duration'],
                    'instructions' => $validated['instructions'] ?? null,
                    'status' => 'active',
                ]);
            }

            AuditLog::create([
                'user_id' => $doctor->id,
                'patient_id' => $patient->id,
                'facility_id' => $doctor->facility_id,
                'action' => 'created_visit',
                'auditable_type' => get_class($visit),
                'auditable_id' => $visit->id,
                'new_values' => [
                    'visit_type' => $visit->visit_type,
                    'diagnosis_category' => $visit->diagnosis_category,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'تم تسجيل الزيارة الطبية وتشفير بياناتها بنجاح.');
    }

    public function destroyVisit(Request $request, MedicalVisit $visit): RedirectResponse
    {
        $doctor = $request->user();
        abort_if($visit->doctor_id !== $doctor->id, 403, 'يمكنك حذف الزيارات التي قمت بتسجيلها فقط.');

        $visit->delete(); // SoftDelete

        AuditLog::create([
            'user_id' => $doctor->id,
            'patient_id' => $visit->patient_id,
            'facility_id' => $doctor->facility_id,
            'action' => 'deleted_visit',
            'auditable_type' => get_class($visit),
            'auditable_id' => $visit->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'تمت أرشفة الزيارة الطبية (حذف منطقي) وتوثيقها في سجل التدقيق.');
    }

    private function getActivePermission(int $doctorId, int $patientId): ?AccessPermission
    {
        return AccessPermission::where('doctor_id', $doctorId)
            ->where('patient_id', $patientId)
            ->where('status', 'approved')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest('granted_at')
            ->first();
    }

    private function hasActivePermission(int $doctorId, int $patientId): bool
    {
        return $this->getActivePermission($doctorId, $patientId) !== null;
    }
}