<?php
// ================================================================
// MODELS AREA DARI USER SAMPE DISEASE
// ================================================================

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

// ────────────────────────────────────────────────────────────────
// app/Models/User.php
// ────────────────────────────────────────────────────────────────
class User extends Authenticatable {
    use HasApiTokens, SoftDeletes;

    protected $fillable = ['name','email','password','role','phone','avatar','is_active'];
    protected $hidden   = ['password','remember_token'];
    protected $casts    = ['email_verified_at' => 'datetime', 'is_active' => 'boolean'];

    public function patient(): HasOne {
        return $this->hasOne(Patient::class);
    }
    public function isPatient(): bool { return $this->role === 'patient'; }
    public function isClinicStaff(): bool { return $this->role === 'clinic_staff'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }
}

// ────────────────────────────────────────────────────────────────
// app/Models/Clinic.php
// ────────────────────────────────────────────────────────────────
class Clinic extends Model {
    protected $fillable = ['name','address','city','phone','email','is_active'];

    public function patients(): HasMany { return $this->hasMany(Patient::class); }
    public function queue(): HasMany    { return $this->hasMany(ClinicQueue::class); }
    public function todayQueue(): HasMany {
        return $this->hasMany(ClinicQueue::class)
                    ->whereDate('queue_date', today())
                    ->orderBy('priority_score')
                    ->orderBy('registered_at');
    }
}

// ────────────────────────────────────────────────────────────────
// app/Models/Patient.php
// ────────────────────────────────────────────────────────────────
class Patient extends Model {
    protected $fillable = [
        'user_id','clinic_id','nik','date_of_birth','gender',
        'blood_type','weight_kg','height_cm','address',
        'medical_history','allergies'
    ];
    protected $casts = [
        'medical_history' => 'array',
        'allergies'       => 'array',
        'date_of_birth'   => 'date',
    ];

    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function clinic(): BelongsTo     { return $this->belongsTo(Clinic::class); }
    public function sessions(): HasMany     { return $this->hasMany(DiagnosisSession::class); }
    public function lifestyleData(): HasMany{ return $this->hasMany(LifestyleData::class); }
    public function queueEntries(): HasMany { return $this->hasMany(ClinicQueue::class); }

    // Helper: hitung umur dari date_of_birth
    public function getAgeAttribute(): int {
        return $this->date_of_birth ? $this->date_of_birth->age : 0;
    }
    public function hasComorbidity(): bool {
        return !empty($this->medical_history);
    }
}

// ────────────────────────────────────────────────────────────────
// app/Models/DiagnosisSession.php
// ────────────────────────────────────────────────────────────────
class DiagnosisSession extends Model {
    protected $fillable = [
        'patient_id','symptoms_input','age_at_check','pain_level',
        'duration_days','has_comorbidity','notes','status'
    ];
    protected $casts = [
        'symptoms_input'  => 'array',
        'has_comorbidity' => 'boolean',
    ];

    public function patient(): BelongsTo        { return $this->belongsTo(Patient::class); }
    public function diagnosisResults(): HasMany  { return $this->hasMany(DiagnosisResult::class, 'session_id'); }
    public function urgencyResult(): HasOne      { return $this->hasOne(UrgencyResult::class, 'session_id'); }
    public function queueEntry(): HasOne         { return $this->hasOne(ClinicQueue::class, 'session_id'); }

    // Ambil top 1 diagnosis
    public function getTopDiagnosisAttribute(): ?DiagnosisResult {
        return $this->diagnosisResults->where('rank', 1)->first();
    }
}

// ────────────────────────────────────────────────────────────────
// app/Models/DiagnosisResult.php
// ────────────────────────────────────────────────────────────────
class DiagnosisResult extends Model {
    public $timestamps  = false;
    protected $fillable = [
        'session_id','rank','disease_name','probability_rf',
        'probability_nb','disease_description','precautions','model_version'
    ];
    protected $casts = ['precautions' => 'array'];

    public function session(): BelongsTo { return $this->belongsTo(DiagnosisSession::class, 'session_id'); }
}

// ────────────────────────────────────────────────────────────────
// app/Models/UrgencyResult.php
// ────────────────────────────────────────────────────────────────
class UrgencyResult extends Model {
    public $timestamps  = false;
    protected $fillable = [
        'session_id','urgency_level','confidence',
        'score_urgent','score_semi','score_normal',
        'action_text','queue_priority','model_version'
    ];

    public function session(): BelongsTo { return $this->belongsTo(DiagnosisSession::class, 'session_id'); }

    public function getEmojiAttribute(): string {
        return match($this->urgency_level) {
            'Urgent' => '🟥', 'Semi' => '🟧', default => '🟩'
        };
    }
    public function getColorAttribute(): string {
        return match($this->urgency_level) {
            'Urgent' => '#FF3B30', 'Semi' => '#FF9500', default => '#34C759'
        };
    }
}

// ────────────────────────────────────────────────────────────────
// app/Models/LifestyleData.php
// ────────────────────────────────────────────────────────────────
class LifestyleData extends Model {
    protected $fillable = [
        'patient_id','sleep_hours','stress_level','physical_activity',
        'work_hours','commute_minutes','bmi_category','risk_level',
        'risk_confidence','lifestyle_cluster','dominant_factors',
        'recommendations','model_version'
    ];
    protected $casts = [
        'dominant_factors' => 'array',
        'recommendations'  => 'array',
    ];

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }

    public function getRiskColorAttribute(): string {
        return match($this->risk_level) {
            'High' => '#FF3B30', 'Medium' => '#FF9500', default => '#34C759'
        };
    }
}

// ────────────────────────────────────────────────────────────────
// app/Models/ClinicQueue.php
// ────────────────────────────────────────────────────────────────
class ClinicQueue extends Model {
    protected $fillable = [
        'clinic_id','patient_id','session_id','queue_number',
        'queue_date','status','urgency_level','priority_score',
        'registered_at','called_at','done_at'
    ];
    protected $casts = [
        'queue_date'    => 'date',
        'registered_at' => 'datetime',
        'called_at'     => 'datetime',
        'done_at'       => 'datetime',
    ];

    public function clinic(): BelongsTo   { return $this->belongsTo(Clinic::class); }
    public function patient(): BelongsTo  { return $this->belongsTo(Patient::class); }
    public function session(): BelongsTo  { return $this->belongsTo(DiagnosisSession::class, 'session_id'); }

    public function getUrgencyEmojiAttribute(): string {
        return match($this->urgency_level) {
            'Urgent' => '🟥', 'Semi' => '🟧', default => '🟩'
        };
    }
    // Scope: antrian aktif hari ini
    public function scopeActiveToday($query, int $clinicId) {
        return $query->where('clinic_id', $clinicId)
                     ->whereDate('queue_date', today())
                     ->whereIn('status', ['waiting','in_progress'])
                     ->orderBy('priority_score')
                     ->orderBy('registered_at');
    }
}

// ────────────────────────────────────────────────────────────────
// app/Models/Symptom.php
// ────────────────────────────────────────────────────────────────
class Symptom extends Model {
    public $timestamps  = false;
    protected $fillable = ['name','display_name','display_name_en','category','severity_weight','description'];
}

// ────────────────────────────────────────────────────────────────
// app/Models/Disease.php
// ────────────────────────────────────────────────────────────────
class Disease extends Model {
    public $timestamps  = false;
    protected $fillable = ['name','display_name','description','precautions','default_urgency'];
    protected $casts    = ['precautions' => 'array'];
}