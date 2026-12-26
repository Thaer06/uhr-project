<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\MedicalVisit;
use Illuminate\Support\Facades\Auth;

class MedicalVisitObserver
{
    public function updated(MedicalVisit $visit): void
    {
        $tracked = [
            'diagnosis_category',
            'diagnosis',
            'symptoms',
            'treatment_plan',
            'clinical_notes',
            'addendums',
        ];

        $changes = $visit->getChanges();
        $oldValues = [];
        $newValues = [];

        foreach ($tracked as $field) {
            if (array_key_exists($field, $changes)) {
                $oldValues[$field] = $visit->getOriginal($field);
                $newValues[$field] = $visit->{$field};
            }
        }

        if (empty($newValues)) {
            return;
        }

        $action = array_key_exists('addendums', $newValues) && count($newValues) === 1
            ? 'added_visit_addendum'
            : 'updated_visit';

        $user = Auth::user();

        AuditLog::create([
            'user_id' => $user?->id ?? $visit->doctor_id,
            'patient_id' => $visit->patient_id,
            'facility_id' => $user?->facility_id ?? $visit->facility_id,
            'action' => $action,
            'is_clinical_change' => true,
            'auditable_type' => MedicalVisit::class,
            'auditable_id' => $visit->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip() ?? '127.0.0.1',
            'user_agent' => request()?->userAgent() ?? 'System',
        ]);
    }
}
