<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Facility extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'governorate',
        'address',
        'phone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function doctors()
    {
        return $this->hasMany(User::class)->where('role', 'doctor');
    }

    public function medicalVisits()
    {
        return $this->hasMany(MedicalVisit::class);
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