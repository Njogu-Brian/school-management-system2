<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Transport;
use App\Models\Attendance;
use App\Models\ParentInfo;
use App\Models\Academics\StudentDiary;
use App\Models\StudentCategory;
use App\Models\Academics\Stream;
use App\Models\Academics\Classroom;
use App\Models\StudentAssignment;
use App\Models\DropOffPoint;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Models\Family;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;


class Student extends Model
{
    use HasFactory;
    use \App\Models\Concerns\NormalizesNameAttributes;

    protected static array $sentenceCaseNameAttributes = [
        'first_name',
        'middle_name',
        'last_name',
        'emergency_contact_name',
    ];
    protected static function boot()
    {
        parent::boot();
        
        // Ensure stream belongs to classroom when saving
        static::saving(function ($student) {
            // Ensure every student has a category (default to "General")
            if (!$student->category_id) {
                $defaultCategory = StudentCategory::firstOrCreate(
                    ['name' => 'General'],
                    ['description' => 'Default category for students']
                );
                $student->category_id = $defaultCategory->id;
            }

            if ($student->stream_id && $student->classroom_id) {
                $stream = Stream::find($student->stream_id);
                if ($stream) {
                    $isValidStream = $stream->classroom_id == $student->classroom_id || 
                                    $stream->classrooms->contains('id', $student->classroom_id);
                    if (!$isValidStream) {
                        // Clear stream if it doesn't belong to classroom
                        $student->stream_id = null;
                    }
                }
            }
        });
    }
    
    protected $fillable = [
        'admission_number',
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'dob',
        'parent_id',
        'family_id',
        'archived_family_id',
        'classroom_id',
        'stream_id',
        'category_id',
        'fiscal_task',
        'nemis_number',
        'knec_assessment_number',
        'kcpe_kjsea_year',
        'nationality',
        'county_of_birth',
        'sub_county_of_birth',
        'location_of_birth',
        'birth_certificate_entry_no',
        'medical_condition',
        'learner_interests',
        'orphan_status',
        'disability_type',
        'archive',
        'is_alumni',
        'alumni_date',
        'trip_id',
        'drop_off_point_id',
        'drop_off_point_other',
        'drop_off_point',
        // Extended demographics (trimmed)
        'religion',
        'allergies',
        'chronic_conditions',
        'emergency_contact_name',
        'emergency_contact_phone',
        'previous_schools',
        'transfer_reason',
        'has_special_needs',
        'special_needs_description',
        'learning_disabilities',
        // Status & lifecycle
        'status',
        'admission_date',
        'enrollment_year',
        'enrollment_term',
        'graduation_date',
        'transfer_date',
        'transfer_to_school',
        'status_change_reason',
        'status_changed_by',
        'status_changed_at',
        'is_readmission',
        'previous_student_id',
        'archived_reason',
        'archived_notes',
        'archived_by',
        'restored_at',
        'restored_reason',
        'restored_by',
        'has_allergies',
        'allergies_notes',
        'is_fully_immunized',
        'residential_area',
        'preferred_hospital',
        'photo_path',
        'photo',
        'birth_certificate_path',
        'marital_status',
    ];

    protected $casts = [
        'dob'               => 'date',
        'admission_date'    => 'date',
        'graduation_date'   => 'date',
        'transfer_date'     => 'date',
        'status_changed_at' => 'datetime',
        'alumni_date'       => 'date',
        'archive'           => 'boolean',
        'is_readmission'    => 'boolean',
        'archived_at'       => 'datetime',
        'archived_by'       => 'integer',
        'restored_at'       => 'datetime',
        'restored_by'       => 'integer',
        'has_allergies'     => 'boolean',
        'is_fully_immunized'=> 'boolean',
        'has_special_needs' => 'boolean',
        'learner_interests' => 'array',
        'kcpe_kjsea_year'   => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(ParentInfo::class, 'parent_id');
    }

    public function diary()
    {
        return $this->hasOne(\App\Models\Academics\StudentDiary::class)
            ->where('channel', \App\Models\Academics\StudentDiary::CHANNEL_TEACHER_PARENT);
    }

    public function diaries()
    {
        return $this->hasMany(\App\Models\Academics\StudentDiary::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function attendanceForToday()
    {
        return $this->hasOne(Attendance::class)->whereDate('date', today());
    }


    public function stream()
    {
        return $this->belongsTo(Stream::class);
    }

    public function category()
    {
        return $this->belongsTo(StudentCategory::class, 'category_id');
    }

    /**
     * Check if student is newly admitted (admitted in the current or recent academic year)
     * This is used to determine if once-only fees should be charged
     */
    public function isNewlyAdmitted(?int $academicYear = null): bool
    {
        // Prefer active academic year, then calendar year
        if ($academicYear === null) {
            $academicYear = (int) (function_exists('get_current_academic_year')
                ? (get_current_academic_year() ?? date('Y'))
                : date('Y'));
        }

        // Explicit joining year wins: child joining this academic year is newly admitted
        if ($this->enrollment_year !== null) {
            return (int) $this->enrollment_year === (int) $academicYear;
        }

        if (! $this->admission_date) {
            // No admission date and no enrollment year - assume existing student
            return false;
        }

        // Handle both Carbon instance and string
        if ($this->admission_date instanceof \Carbon\Carbon) {
            $admissionYear = (int) $this->admission_date->format('Y');
        } else {
            $admissionYear = (int) date('Y', strtotime($this->admission_date));
        }

        // Admitted in this academic year or later
        if ($admissionYear >= $academicYear) {
            return true;
        }

        // Late calendar-year registration (e.g. Dec 2026) for the upcoming academic year
        // (2027): treat as newly admitted when they have no invoices before that year.
        if ($admissionYear === ((int) $academicYear - 1)) {
            return ! \App\Models\Invoice::query()
                ->where('student_id', $this->id)
                ->where(function ($q) {
                    $q->whereNull('reversed_at')
                        ->where(function ($q2) {
                            $q2->whereNull('status')->orWhere('status', '<>', 'reversed');
                        });
                })
                ->where('year', '<', $academicYear)
                ->exists();
        }

        return false;
    }

    /**
     * Scope: students who are active for the current term (excludes those enrolling in a future term).
     * Use for attendance, communications "all students", etc.
     */
    public function scopeActiveForCurrentTerm(Builder $query, ?int $year = null, ?int $term = null): Builder
    {
        $year = $year ?? (int) (setting('current_year') ?? date('Y'));
        $term = $term ?? get_current_term_number() ?? 1;

        return $query->where(function ($q) use ($year, $term) {
            $q->whereNull('enrollment_year')
                ->orWhereNull('enrollment_term')
                ->orWhere(function ($q2) use ($year, $term) {
                    $q2->where('enrollment_year', '<', $year)
                        ->orWhere(function ($q3) use ($year, $term) {
                            $q3->where('enrollment_year', $year)
                                ->where('enrollment_term', '<=', $term);
                        });
                });
        });
    }

    /**
     * Check if this student is active for the current term (not enrolling in a future term).
     */
    public function isActiveForCurrentTerm(?int $year = null, ?int $term = null): bool
    {
        if ($this->enrollment_year === null || $this->enrollment_term === null) {
            return true;
        }
        $year = $year ?? (int) (setting('current_year') ?? date('Y'));
        $term = $term ?? get_current_term_number() ?? 1;
        if ($this->enrollment_year < $year) {
            return true;
        }
        if ($this->enrollment_year === $year && $this->enrollment_term <= $term) {
            return true;
        }
        return false;
    }

    public function getFullNameAttribute()
    {
        return format_person_name($this->first_name, $this->middle_name, $this->last_name);
    }

    /**
     * Display label for student search / dropdowns: "Name (Admission) · Class · Stream".
     * Use middot (not en-dash) so labels stay readable when encodings differ.
     */
    public function getSearchDisplayAttribute()
    {
        $base = $this->full_name . ' (' . ($this->admission_number ?? '') . ')';
        if (!$this->relationLoaded('classroom') && $this->classroom_id) {
            $this->load('classroom');
        }
        if (!$this->relationLoaded('stream') && $this->stream_id) {
            $this->load('stream');
        }
        $classPart = $this->classroom
            ? ($this->stream ? $this->classroom->name . ' · ' . $this->stream->name : $this->classroom->name)
            : null;
        return $classPart ? $base . ' · ' . $classPart : $base;
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class)->withoutGlobalScope('offered');
    }
    /**
     * Get siblings via family_id (not through pivot table)
     * This ensures siblings are only retrieved from the same family
     * IMPORTANT: Siblings should ONLY be determined by family_id, not through a pivot table
     * The old belongsToMany relationship used a pivot table that may have incorrect data
     */
    public function siblings()
    {
        // If no family_id, return empty query
        if (!$this->family_id) {
            return Student::whereRaw('1 = 0');
        }
        
        // Return a query builder that filters by family_id
        // This replaces the old belongsToMany relationship that used student_siblings pivot table
        // Limit to reasonable number of siblings (max 10) to prevent data issues
        return Student::where('family_id', $this->family_id)
            ->where('id', '!=', $this->id)
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->limit(10); // Safety limit - if a family has more than 10 siblings, there's likely a data issue
    }
    public function assignments()
    {
        return $this->hasMany(StudentAssignment::class);
    }

    public function assignment()
    {
        [$year, $term] = \App\Services\TransportFeeService::resolveYearAndTerm();

        return $this->hasOne(StudentAssignment::class)
            ->where('year', $year)
            ->where('term', $term);
    }
    public function family()
    {
        return $this->belongsTo(Family::class);
    }
    public function invoices()
    {
        return $this->hasMany(\App\Models\Invoice::class);
    }
    public function transport()
    {
        return $this->hasOne(Transport::class);
    }
    public function dropOffPoint()
    {
        return $this->belongsTo(DropOffPoint::class, 'drop_off_point_id');
    }
    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    // New relationships for enhanced features
    public function medicalRecords()
    {
        return $this->hasMany(StudentMedicalRecord::class);
    }

    public function disciplinaryRecords()
    {
        return $this->hasMany(StudentDisciplinaryRecord::class);
    }

    public function extracurricularActivities()
    {
        return $this->hasMany(StudentExtracurricularActivity::class);
    }

    public function academicHistory()
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function currentAcademicHistory()
    {
        return $this->hasOne(StudentAcademicHistory::class)->where('is_current', true);
    }

    public function statusChangedBy()
    {
        return $this->belongsTo(\App\Models\User::class, 'status_changed_by');
    }

    public function previousStudent()
    {
        return $this->belongsTo(Student::class, 'previous_student_id');
    }

    public function swimmingWallet()
    {
        return $this->hasOne(SwimmingWallet::class);
    }

    public function swimmingAttendance()
    {
        return $this->hasMany(SwimmingAttendance::class);
    }

    public function swimmingLedger()
    {
        return $this->hasMany(SwimmingLedger::class);
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    protected static function booted()
    {
        static::addGlobalScope('active', function (Builder $builder) {
            // archive flag, alumni flag, OR archived_at timestamp (some legacy rows
            // set archived_at without flipping archive=1 — treat those as inactive too).
            $builder->where('archive', 0)
                    ->where('is_alumni', false)
                    ->whereNull('archived_at');
        });

        static::created(function (self $student) {
            if (!$student->diary()->exists()) {
                $student->diary()->create();
            }
        });
    }
    public static function withArchived()
    {
        return (new static)->newQueryWithoutScope('active');
    }
    
    public static function withAlumni()
    {
        return (new static)->newQueryWithoutScope('active');
    }
    
    public static function activeOnly()
    {
        return static::where('archive', 0)
            ->where('is_alumni', false)
            ->whereNull('archived_at');
    }

    /**
     * True when the learner should be excluded from live fee/dashboard rosters.
     */
    public function isInactiveLearner(): bool
    {
        return (bool) $this->archive
            || (bool) $this->is_alumni
            || $this->archived_at !== null;
    }

    /**
     * Fee balance / posting / dashboard: never include archived, alumni, or last-class leavers.
     */
    public function scopeForFeeRoster(Builder $query): Builder
    {
        return $query
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->whereNull('archived_at')
            // Terminal class (no next_class_id) = leaving / alumni track — keep them off fee rosters.
            ->whereHas('classroom', function (Builder $c) {
                $c->whereNotNull('next_class_id');
            });
    }

    /**
     * Route-model binding should allow archived & alumni students too.
     * Otherwise nested resources (medical, disciplinary, academic history, etc.)
     * can 404/500 due to the global "active" scope.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $field = $field ?: $this->getRouteKeyName();
        return static::withArchived()->where($field, $value)->firstOrFail();
    }

    /**
     * Get total outstanding balance including balance brought forward from legacy data.
     * 
     * @return float Total outstanding balance
     */
    public function getTotalOutstandingBalance(): float
    {
        return \App\Services\StudentBalanceService::getTotalOutstandingBalance($this);
    }

    /**
     * Get balance brought forward from legacy data.
     * 
     * @return float Balance brought forward (0 if none)
     */
    public function getBalanceBroughtForward(): float
    {
        return \App\Services\StudentBalanceService::getBalanceBroughtForward($this);
    }

    /**
     * Get balance from invoices only (excluding balance brought forward).
     * 
     * @return float Invoice balance
     */
    public function getInvoiceBalance(): float
    {
        return \App\Services\StudentBalanceService::getInvoiceBalance($this);
    }
    public function getNameAttribute()
    {
        return format_person_name($this->first_name, $this->middle_name, $this->last_name);
    }

    public function getPhotoUrlAttribute(): string
    {
        // prefer stored photo (photo_path or photo)
        $path = $this->photo_path ?? $this->photo ?? null;

        if ($path) {
            // Normalize path separators and trim
            $path = str_replace('\\', '/', trim($path));
            $path = ltrim($path, '/');
            
            // Check if file exists on public disk
            if (storage_public()->exists($path)) {
                $u = storage_public_url($path);
                if ($u) {
                    return $u;
                }
            }
            
            // Fallback: try direct asset() approach
            try {
                $fullPath = storage_path('app/public/' . $path);
                if (file_exists($fullPath)) {
                    $u = asset('storage/' . $path);
                    return str_starts_with($u, 'http') ? $u : url($u);
                }
                
                // Also check public/storage (symlink target)
                $publicPath = public_path('storage/' . $path);
                if (file_exists($publicPath)) {
                    $u = asset('storage/' . $path);
                    return str_starts_with($u, 'http') ? $u : url($u);
                }
            } catch (\Exception $e) {
                // Fall through to fallback
            }
        }

        // Nice initials fallback (no "av" weirdness)
        $name = format_person_name($this->first_name, $this->middle_name, $this->last_name);
        return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=6c63ff&color=fff&size=128&rounded=true';
    }

}
