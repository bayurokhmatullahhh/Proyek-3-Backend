<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosisSession extends Model
{
    protected $table = 'diagnosis_sessions';

    protected $fillable = [
        'patient_id',
        'symptoms_input',
        'age_at_check',
        'pain_level',
        'duration_days',
        'has_comorbidity',
        'notes',
        'status',

        // 🔥 INI PENTING BANGET
        'top_disease',
        'urgency',
        'confidence',
    ];
}