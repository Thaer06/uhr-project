<?php

namespace App\Models;

use App\Observers\MedicalVisitObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy([MedicalVisitObserver::class])]
class MedicalVisit extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'facility_id',
        'visit_date',
        'visit_type',
        'diagnosis_category',
        'diagnosis',
        'symptoms',
        'treatment_plan',
        'clinical_notes',
        'addendums',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'datetime',
            'diagnosis' => 'encrypted',
            'symptoms' => 'encrypted',
            'treatment_plan' => 'encrypted',
            'clinical_notes' => 'encrypted',
            'addendums' => 'encrypted:array',
        ];
    }

    public function canBeDirectlyEdited(): bool
    {
        return $this->created_at !== null && $this->created_at->gt(now()->subHours(24));
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }
}