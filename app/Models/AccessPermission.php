<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Builder, Model};

class AccessPermission extends Model
{
    protected $fillable = [
        'patient_id',
        'doctor_id',
        'facility_id',
        'access_method',
        'status',
        'reason',
        'granted_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'approved'
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'approved')
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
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
}