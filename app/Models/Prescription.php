<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class Prescription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'medical_visit_id',
        'patient_id',
        'doctor_id',
        'medication_id',
        'dosage',
        'frequency',
        'duration',
        'instructions',
        'status',
    ];

    public function medicalVisit()
    {
        return $this->belongsTo(MedicalVisit::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function medication()
    {
        return $this->belongsTo(Medication::class);
    }
}