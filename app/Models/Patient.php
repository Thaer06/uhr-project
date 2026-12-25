<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Patient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'uuid',
        'access_pin',
        'date_of_birth',
        'gender',
        'governorate',
        'blood_type',
        'allergies',
        'chronic_diseases',
        'emergency_contact_name',
        'emergency_contact_phone',
        'show_emergency_card',
    ];

    protected $hidden = [
        'access_pin',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'access_pin' => 'hashed',
            'allergies' => 'encrypted',
            'chronic_diseases' => 'encrypted',
            'show_emergency_card' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Patient $patient) {
            if (empty($patient->uuid)) {
                $patient->uuid = (string) Str::uuid();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function medicalVisits()
    {
        return $this->hasMany(MedicalVisit::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function accessPermissions()
    {
        return $this->hasMany(AccessPermission::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}