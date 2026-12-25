<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medication extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'generic_name',
        'category',
        'dosage_form',
        'availability_status',
    ];

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }
}