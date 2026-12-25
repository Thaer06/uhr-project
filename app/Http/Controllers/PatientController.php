<?php

namespace App\Http\Controllers;

use App\Models\AccessPermission;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function dashboard(Request $request): View
    {
        $patient = $request->user()->patient;
        abort_if(! $patient, 404, 'لا يوجد ملف مريض مرتبط بهذا الحساب.');

        $visits = $patient->medicalVisits()
            ->with(['doctor', 'facility', 'prescriptions.medication'])
            ->latest('visit_date')
            ->get();

        $permissions = $patient->accessPermissions()
            ->with(['doctor', 'facility'])
            ->latest()
            ->get();

        $auditLogs = $patient->auditLogs()
            ->with(['user', 'facility'])
            ->latest()
            ->take(25)
            ->get();

        $activePermissionsCount = $permissions->filter(fn ($p) => $p->isActive())->count();

        return view('patient.dashboard', compact(
            'patient',
            'visits',
            'permissions',
            'auditLogs',
            'activePermissionsCount'
        ));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $patient = $request->user()->patient;
        abort_if(! $patient, 404);

        $validated = $request->validate([
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female'],
            'governorate' => ['required', 'string', 'max:50'],
            'blood_type' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'chronic_diseases' => ['nullable', 'string', 'max:1000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:25'],
        ]);

        $patient->update([
            ...$validated,
            'show_emergency_card' => $request->boolean('show_emergency_card'),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'action' => 'updated_profile',
            'auditable_type' => get_class($patient),
            'auditable_id' => $patient->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'تم تحديث بياناتك الطبية وبطاقة الطوارئ وتشفيرها بنجاح.');
    }

    public function updatePin(Request $request): RedirectResponse
    {
        $patient = $request->user()->patient;
        abort_if(! $patient, 404);

        $validated = $request->validate([
            'access_pin' => ['required', 'digits:4', 'confirmed'],
        ], [
            'access_pin.digits' => 'رمز الوصول السريع (PIN) يجب أن يتكون من 4 أرقام بالضبط.',
            'access_pin.confirmed' => 'تأكيد رمز الـ PIN غير مطابق.',
        ]);

        $patient->update([
            'access_pin' => $validated['access_pin'],
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'action' => 'updated_pin',
            'auditable_type' => get_class($patient),
            'auditable_id' => $patient->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'تم تحديث رمز الوصول السريع (PIN) بنجاح.');
    }

    public function revokePermission(Request $request, AccessPermission $permission): RedirectResponse
    {
        $patient = $request->user()->patient;
        abort_if(! $patient || $permission->patient_id !== $patient->id, 403);

        $permission->update([
            'status' => 'revoked',
            'expires_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'facility_id' => $permission->facility_id,
            'action' => 'revoked_access',
            'auditable_type' => get_class($permission),
            'auditable_id' => $permission->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'تم سحب صلاحية الوصول من الطبيب بنجاح.');
    }
}