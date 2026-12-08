<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Staff extends Model
{
    use HasFactory;
    use \App\Models\Concerns\NormalizesNameAttributes;

    protected static array $sentenceCaseNameAttributes = [
        'first_name',
        'middle_name',
        'last_name',
        'emergency_contact_name',
    ];

    protected $fillable = [
        'user_id','staff_id','biometric_emp_code','biometric_exempt','first_name','middle_name','last_name',
        'work_email','personal_email','phone_number','id_number',
        'date_of_birth','gender','marital_status','residential_address',
        'emergency_contact_name','emergency_contact_relationship','emergency_contact_phone',
        'kra_pin','nssf','nhif','bank_name','bank_branch','bank_account','bank_id','bank_branch_id','payment_method',
        'department_id','job_title_id','staff_category_id','supervisor_id',
        'photo','status',
        'hire_date','termination_date','employment_status','employment_type',
        'contract_start_date','contract_end_date',
        'max_lessons_per_week','basic_salary'
    ];

    protected $casts = [
        'hire_date' => 'date',
        'termination_date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'date_of_birth' => 'date',
        'basic_salary' => 'decimal:2',
        'biometric_exempt' => 'boolean',
    ];

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            // photo holds a path like "staff_photos/xxx.jpg" saved on the "public" disk
            $path = str_replace('\\', '/', trim($this->photo)); // Normalize path separators and trim
            
            // Remove leading slash if present
            $path = ltrim($path, '/');
            
            // Use Storage facade to generate URL (handles symlink automatically)
            try {
                if (storage_public()->exists($path)) {
                    $u = storage_public_url($path);
                    if ($u) {
                        return $u;
                    }
                }
            } catch (\Exception $e) {
                // Fall through to fallback
            }
            
            // Fallback: try direct asset() approach
            try {
                $fullPath = storage_path('app/public/'.$path);
                if (file_exists($fullPath)) {
                    $u = asset('storage/'.$path);
                    return str_starts_with($u, 'http') ? $u : url($u);
                }
                
                // Also check public/storage (symlink target)
                $publicPath = public_path('storage/'.$path);
                if (file_exists($publicPath)) {
                    $u = asset('storage/'.$path);
                    return str_starts_with($u, 'http') ? $u : url($u);
                }
            } catch (\Exception $e) {
                // Fall through to fallback
            }
        }
        
        // Fallback to initials avatar
        return 'https://ui-avatars.com/api/?name='.urlencode($this->full_name).'&background=0D8ABC&color=fff&size=128';
    }
    public function user(){ return $this->belongsTo(User::class); }
    public function supervisor(){ return $this->belongsTo(Staff::class, 'supervisor_id'); }
    public function subordinates(){ return $this->hasMany(Staff::class, 'supervisor_id'); }

    /** Additional supervisors beyond the primary supervisor_id. */
    public function supervisors()
    {
        return $this->belongsToMany(
            Staff::class,
            'staff_supervisor',
            'staff_id',
            'supervisor_staff_id'
        )->withTimestamps();
    }

    /** Staff members who list this staff as a supervisor (primary or additional). */
    public function supervisedStaff()
    {
        return $this->belongsToMany(
            Staff::class,
            'staff_supervisor',
            'supervisor_staff_id',
            'staff_id'
        )->withTimestamps();
    }

    /**
     * Sync supervisor assignments (primary + additional).
     *
     * @param  int[]  $supervisorIds
     */
    public function syncSupervisorAssignments(array $supervisorIds): void
    {
        $supervisorIds = array_values(array_unique(array_filter(array_map('intval', $supervisorIds))));
        $supervisorIds = array_values(array_filter($supervisorIds, fn ($id) => $id !== (int) $this->id));

        $this->supervisor_id = $supervisorIds[0] ?? null;
        $this->save();

        $this->supervisors()->sync($supervisorIds);
    }
    public function meta(){ return $this->hasMany(StaffMeta::class); }

    public function category(){ return $this->belongsTo(StaffCategory::class, 'staff_category_id'); }
    public function department(){ return $this->belongsTo(Department::class, 'department_id'); }
    public function jobTitle(){ return $this->belongsTo(JobTitle::class, 'job_title_id'); }
    public function position(){ return $this->belongsTo(JobTitle::class, 'job_title_id'); } // Alias for jobTitle

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function bankBranch()
    {
        return $this->belongsTo(BankBranch::class, 'bank_branch_id');
    }

    /**
     * I&M salary-upload bank cell value, e.g. "EQUITY BANK - 68".
     */
    public function imBankDisplayName(): ?string
    {
        if ($this->bank?->display_name) {
            return $this->bank->display_name;
        }

        $raw = trim((string) ($this->bank_name ?? ''));
        if ($raw === '') {
            return null;
        }

        $match = Bank::query()
            ->where(function ($q) use ($raw) {
                $q->where('display_name', $raw)
                    ->orWhere('name', $raw)
                    ->orWhereRaw('LOWER(name) = ?', [strtolower($raw)])
                    ->orWhereRaw('LOWER(display_name) = ?', [strtolower($raw)]);
            })
            ->first();

        return $match?->display_name ?: $raw;
    }

    /**
     * I&M salary-upload branch cell value, e.g. "Westlands - 068".
     */
    public function imBankBranchLabel(): ?string
    {
        if ($this->bankBranch?->label) {
            return $this->bankBranch->label;
        }

        $raw = trim((string) ($this->bank_branch ?? ''));

        return $raw !== '' ? $raw : null;
    }

    public function getFullNameAttribute(): string
    {
        return format_person_name($this->first_name, $this->middle_name, $this->last_name);
    }

    /** Alias used across HR/payroll views (`$staff->name`). */
    public function getNameAttribute(): string
    {
        return $this->full_name !== '' ? $this->full_name : (string) ($this->staff_id ?? ('#'.$this->id));
    }

    public function teachesSubjectInClass(int $subjectId, int $classroomId): bool
    {
        return \DB::table('classroom_subjects')
            ->where('staff_id', $this->id)
            ->where('subject_id', $subjectId)
            ->where('classroom_id', $classroomId)
            ->exists();
    }

    public function leaveBalances()
    {
        return $this->hasMany(StaffLeaveBalance::class);
    }

    public function salaryStructures()
    {
        return $this->hasMany(SalaryStructure::class);
    }

    public function activeSalaryStructure()
    {
        return $this->hasOne(SalaryStructure::class)->active()->latest('effective_from');
    }

    public function payrollRecords()
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function salaryHistory()
    {
        return $this->hasMany(SalaryHistory::class);
    }

    public function advances()
    {
        return $this->hasMany(StaffAdvance::class);
    }

    public function activeAdvances()
    {
        return $this->hasMany(StaffAdvance::class)->where('status', 'active');
    }

    public function customDeductions()
    {
        return $this->hasMany(CustomDeduction::class);
    }

    public function activeCustomDeductions()
    {
        return $this->hasMany(CustomDeduction::class)->where('status', 'active');
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function attendance()
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function documents()
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function statutoryExemptions()
    {
        return $this->hasMany(StaffStatutoryExemption::class);
    }

    public function hasStatutoryExemption(string $code): bool
    {
        return $this->statutoryExemptions
            ->contains('deduction_code', strtolower($code));
    }

    public function statutoryExemptionCodes(): array
    {
        return $this->statutoryExemptions
            ->pluck('deduction_code')
            ->map(fn ($code) => strtolower($code))
            ->toArray();
    }

    public function hasNssfNumber(): bool
    {
        return filled(trim((string) $this->nssf));
    }

    /**
     * Stored exemptions, plus NSSF when the member has no NSSF number.
     * Payroll must not deduct NSSF for a member who cannot be remitted.
     *
     * @return array<int, string>
     */
    public function payrollExemptionCodes(): array
    {
        $codes = $this->statutoryExemptionCodes();
        if (! $this->hasNssfNumber()) {
            $codes[] = 'nssf';
        }

        return array_values(array_unique($codes));
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isArchived(): bool
    {
        return ($this->status ?? '') === 'archived';
    }
}
