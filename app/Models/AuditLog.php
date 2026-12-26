<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'patient_id',
        'facility_id',
        'action',
        'is_clinical_change',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'is_clinical_change' => 'boolean',
            'old_values' => 'encrypted:array',
            'new_values' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('سجل التدقيق محمي ضد التعديل (Append-Only).');
        });

        static::deleting(function () {
            throw new RuntimeException('سجل التدقيق محمي ضد الحذف (Append-Only).');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function auditable()
    {
        return $this->morphTo();
    }
}
