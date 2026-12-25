<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmergencyCardController extends Controller
{
    public function show(Request $request, string $uuid): View
    {
        $patient = Patient::where('uuid', $uuid)
            ->with('user')
            ->firstOrFail();

        // تسجيل عملية فتح بطاقة الطوارئ في سجل التدقيق
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'patient_id' => $patient->id,
            'facility_id' => $request->user()?->facility_id,
            'action' => 'viewed_emergency_card',
            'auditable_type' => get_class($patient),
            'auditable_id' => $patient->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return view('emergency.card', compact('patient'));
    }
}