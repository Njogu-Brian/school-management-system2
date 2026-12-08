<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use App\Models\Staff;
use App\Models\StaffMeta;
use App\Models\User;
use App\Models\Setting;
use App\Models\EmailTemplate;
use App\Models\CommunicationTemplate;
use App\Models\Department;
use App\Models\JobTitle;
use App\Models\CustomField;
use App\Models\StaffCategory;
use App\Services\CommunicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use App\Exports\StaffTemplateExport;
use App\Services\Academics\StaffTeachingAssignmentReleaseService;
use App\Services\Academics\TeacherAssignmentService;

class StaffController extends Controller
{
    protected $comm;
    protected array $statutoryDeductionCodes = ['nssf', 'nhif', 'shif', 'housing_levy', 'paye'];

    public function __construct(CommunicationService $comm)
    {
        $this->comm = $comm;
    }

    public function index()
    {
        $query = Staff::with(['supervisor', 'meta', 'category', 'department', 'jobTitle']);

        // Search functionality
        if (request()->filled('q')) {
            $search = request('q');
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('middle_name', 'like', "%{$search}%")
                  ->orWhere('work_email', 'like', "%{$search}%")
                  ->orWhere('personal_email', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('staff_id', 'like', "%{$search}%")
                  ->orWhere('id_number', 'like', "%{$search}%");
            });
        }

        // Department filter
        if (request()->filled('department_id')) {
            $query->where('department_id', request('department_id'));
        }

        // Status filter (only active and archived exist in model)
        if (request()->filled('status')) {
            $status = request('status');
            if (in_array($status, ['active', 'archived'])) {
                $query->where('status', $status);
            }
        } else {
            // Default: show only active staff
            $query->where('status', 'active');
        }

        // Pagination
        $staff = $query->orderBy('first_name')->orderBy('last_name')->paginate(20)->withQueryString();

        // Summary statistics
        $totalStaff = Staff::count();
        $activeStaff = Staff::where('status', 'active')->count();
        $archivedStaff = Staff::where('status', 'archived')->count();
        $departments = Department::withCount('staff')->get();

        return view('staff.index', compact('staff', 'totalStaff', 'activeStaff', 'archivedStaff', 'departments'));
    }

    public function create()
    {
        $supervisors   = Staff::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
        $categories    = StaffCategory::all();
        $departments   = Department::all();
        $jobTitles     = JobTitle::all();
        $customFields  = CustomField::where('module', 'staff')->get();
        $spatieRoles   = Role::all();
        $banks         = \App\Models\Bank::active()->with(['branches' => fn ($q) => $q->active()->orderBy('name')])->orderBy('sort_order')->orderBy('name')->get();

        return view('staff.create', [
            'staff'        => null,
            'supervisors'  => $supervisors,
            'categories'   => $categories,
            'departments'  => $departments,
            'jobTitles'    => $jobTitles,
            'customFields' => $customFields,
            'spatieRoles'  => $spatieRoles,
            'banks'        => $banks,
        ]);
    }

    public function store(Request $request)
{
    $request->merge([
        'biometric_emp_code' => $request->filled('biometric_emp_code')
            ? trim((string) $request->biometric_emp_code)
            : null,
    ]);

    // Validate core, HR, and access role
    $request->validate([
        'first_name'   => 'required|string|max:255',
        'last_name'    => 'required|string|max:255',
        'work_email'   => [
            'required','email',
            Rule::unique('users','email'),
            Rule::unique('staff','work_email'),
        ],
        'personal_email' => 'nullable|email',
        'id_number'    => 'required',
        'phone_number' => 'required',
        'department_id'     => 'nullable|exists:departments,id',
        'job_title_id'      => 'nullable|exists:job_titles,id',
        'staff_category_id' => 'nullable|exists:staff_categories,id',
        'supervisor_id'     => 'nullable|exists:staff,id',
        'supervisor_ids'    => 'nullable|array',
        'supervisor_ids.*'  => 'exists:staff,id',
        'spatie_role_ids'   => 'nullable|array',
        'spatie_role_ids.*' => 'integer|exists:roles,id',
            'emergency_contact_relationship' => 'nullable|string|max:100',
            'residential_address' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
            'basic_salary' => 'nullable|numeric|min:0',
            'max_lessons_per_week' => 'nullable|integer|min:0',
            'payment_method' => 'nullable|in:bank,mpesa',
            'bank_id' => 'nullable|exists:banks,id',
            'bank_branch_id' => 'nullable|exists:bank_branches,id',
            'biometric_emp_code' => 'nullable|string|max:32|unique:staff,biometric_emp_code',
            'statutory_exemptions' => 'nullable|array',
            'statutory_exemptions.*' => 'in:nssf,nhif,shif,housing_levy,paye',
        ]);

        DB::beginTransaction();
    try {
        $passwordPlain = $request->id_number;

        // 1) Create user (login with work email)
        $user = User::create([
            'name'                 => $request->first_name . ' ' . $request->last_name,
            'email'                => $request->work_email,
            'password'             => \Hash::make($passwordPlain),
            'must_change_password' => true,
        ]);

        // 2) Assign Spatie roles (guard 'web') — multiple allowed
        $roleNames = $this->resolveSpatieRoleNames($request->input('spatie_role_ids', []));
        if (!empty($roleNames)) {
            $user->syncRoles($roleNames);
        } else {
            // Auto-role by category if none selected (optional defaults)
            if ((int)$request->staff_category_id === 1) {
                $user->assignRole('Teacher');
            } elseif ((int)$request->staff_category_id === 2) {
                $user->assignRole('Administrator');
            } else {
                $user->assignRole('Staff');
            }
        }

        // 3) Generate staff ID
        $prefix = Setting::get('staff_id_prefix', 'STAFF');
        $start  = Setting::getInt('staff_id_start', 1001);
        $staffId = $prefix . $start;

        // 4) Build staff payload (HR + profile)
        $staffData = $request->only([
            'first_name','middle_name','last_name',
            'work_email','personal_email','phone_number','id_number',
            'date_of_birth','gender','marital_status',
            'residential_address',
            'emergency_contact_name','emergency_contact_relationship','emergency_contact_phone',
            'kra_pin','nssf','nhif','bank_name','bank_branch','bank_account','bank_id','bank_branch_id','payment_method',
            'department_id','job_title_id','supervisor_id','staff_category_id',
            'basic_salary','max_lessons_per_week',
            'biometric_emp_code',
        ]);
        $staffData = \App\Support\StaffBankSync::apply($staffData);
        $staffData['biometric_emp_code'] = filled($staffData['biometric_emp_code'] ?? null)
            ? trim((string) $staffData['biometric_emp_code'])
            : null;
        $staffData['biometric_exempt'] = $request->boolean('biometric_exempt');
        $phoneService = app(\App\Services\PhoneNumberService::class);
        $staffData['phone_number'] = $phoneService->formatWithCountryCode($staffData['phone_number'] ?? null, '+254');
        $staffData['emergency_contact_phone'] = $phoneService->formatWithCountryCode($staffData['emergency_contact_phone'] ?? null, '+254');
        $staffData['payment_method'] = $staffData['payment_method'] ?? 'bank';
        $staffData['user_id']  = $user->id;
        $staffData['staff_id'] = $staffId;
        $staffData = $this->withoutPayFields($staffData);

        if ($request->hasFile('photo')) {
            $staffData['photo'] = $request->file('photo')->store('staff_photos', config('filesystems.public_disk', 'public'));
        }

        $staff = Staff::create($staffData);
        $this->syncStaffSupervisorsFromRequest($staff, $request);
        $userId = auth()->id();
        $this->logPhoneNormalization(Staff::class, $staff->id, 'phone_number', $request->phone_number, $staffData['phone_number'] ?? null, '+254', 'staff_create', $userId);
        $this->logPhoneNormalization(Staff::class, $staff->id, 'emergency_contact_phone', $request->emergency_contact_phone, $staffData['emergency_contact_phone'] ?? null, '+254', 'staff_create', $userId);

        // 5) Increment counter
        Setting::setInt('staff_id_start', $start + 1);

        // 6) Save statutory exemptions
        if (\App\Support\NavAccess::canSeeSalaries()) {
            $this->syncStatutoryExemptions($staff, $request->input('statutory_exemptions', []));
        }

        // 6) Save custom fields metadata
        if ($request->has('custom_fields')) {
            foreach ($request->custom_fields as $key => $value) {
                StaffMeta::updateOrCreate(
                    ['staff_id' => $staff->id, 'field_key' => $key],
                    ['field_value' => $value]
                );
            }
        }

        // 6.5) Create salary structure if basic_salary is provided
        if (\App\Support\NavAccess::canSeeSalaries() && $request->filled('basic_salary')) {
            \App\Models\SalaryStructure::updateOrCreate(
                [
                    'staff_id' => $staff->id,
                    'is_active' => true,
                ],
                [
                    'basic_salary' => $request->basic_salary,
                    'housing_allowance' => 0,
                    'transport_allowance' => 0,
                    'medical_allowance' => 0,
                    'other_allowances' => 0,
                    'effective_from' => now()->startOfMonth(),
                    'is_active' => true,
                    'created_by' => auth()->id(),
                ]
            )->calculateTotals()->save();
        }

        // 7) Notifications via templates - Send welcome email and SMS
        // Get school settings for templates
        $schoolName = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'school_name')->value('value') ?? config('app.name', 'School');
        $appUrl = config('app.url');
        
        // Prepare template variables matching CommunicationTemplateSeeder placeholders
        $vars = [
            'staff_name' => $user->name,
            'school_name' => $schoolName,
            'app_url' => $appUrl,
            'login_email' => $user->email,
            'temporary_password' => $passwordPlain,
            'staff_role' => $staff->jobTitle->name ?? $staff->category->name ?? 'Staff Member',
            // Legacy support for old template format
            'name'     => $user->name,
            'login'    => $user->email,
            'password' => $passwordPlain,
            'staff_id' => $staff->staff_id,
        ];

        // Use templates from CommunicationTemplateSeeder
        // Template codes: staff_welcome_sms, staff_welcome_email, staff_welcome_whatsapp
        $emailTpl = CommunicationTemplate::where('code', 'staff_welcome_email')->first();
        $smsTpl   = CommunicationTemplate::where('code', 'staff_welcome_sms')->first();
        
        // Fallback: create templates if seeder hasn't run yet
        if (!$emailTpl) {
            $emailTpl = CommunicationTemplate::firstOrCreate(
                ['code' => 'staff_welcome_email'],
                [
                    'title' => 'Welcome Staff (Email)',
                    'type' => 'email',
                    'subject' => 'Welcome to {{school_name}} – Staff Account Details',
                    'content' => "Dear {{staff_name}},\n\nWelcome to the {{school_name}} team!\n\nYour staff account has been set up. Below are your login details:\nLogin URL: {{app_url}}\nEmail: {{login_email}}\nTemporary Password: {{temporary_password}}\n\nPlease log in and update your profile.\n\nWe wish you success as {{staff_role}}.\n\nWarm regards,\n{{school_name}} Management",
                ]
            );
        }
        
        if (!$smsTpl) {
            $smsTpl = CommunicationTemplate::firstOrCreate(
                ['code' => 'staff_welcome_sms'],
                [
                    'title' => 'Welcome Staff (SMS/WA)',
                    'type' => 'sms',
                    'subject' => null,
                    'content' => "Dear {{staff_name}},\n\nWelcome to {{school_name}}!\nYour staff account has been created successfully.\n\nLogin URL: {{app_url}}\nEmail: {{login_email}}\n\nWe are excited to have you join our team.\n\nRegards,\n{{school_name}}",
                ]
            );
        }

        // Send email notification
        if ($emailTpl && $user->email) {
            try {
                $subject = $this->fillTemplate($emailTpl->subject ?? 'Welcome to ' . config('app.name'), $vars);
                $body    = $this->fillTemplate($emailTpl->content, $vars);
                // Pass relative path - GenericMail will handle the full path
                $attachmentPath = $emailTpl->attachment ?? null;

                $this->comm->sendEmail(
                    'staff',
                    $staff->id, // Use staff->id, not user->id
                    $user->email,
                    $subject,
                    $body,
                    $attachmentPath
                );
            } catch (\Exception $e) {
                Log::warning('Failed to send welcome email to staff', [
                    'staff_id' => $staff->id,
                    'email' => $user->email,
                    'error' => $e->getMessage()
                ]);
                // Don't fail the entire transaction if email fails
            }
        }

        // Send SMS notification
        if ($smsTpl && $staff->phone_number) {
            try {
                $smsBody = $this->fillTemplate($smsTpl->content, $vars);
                $smsTitle = $smsTpl->title ? $this->fillTemplate($smsTpl->title, $vars) : 'Welcome to ' . config('app.name');
                $smsResult = $this->comm->sendSMS('staff', $staff->id, $staff->phone_number, $smsBody, $smsTitle);
                if (!($smsResult['success'] ?? false)) {
                    Log::warning('Welcome SMS send returned failed status for staff', [
                        'staff_id' => $staff->id,
                        'phone' => $staff->phone_number,
                        'error' => $smsResult['error'] ?? 'Unknown SMS error',
                        'result' => $smsResult['result'] ?? null,
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to send welcome SMS to staff', [
                    'staff_id' => $staff->id,
                    'phone' => $staff->phone_number,
                    'error' => $e->getMessage()
                ]);
                // Don't fail the entire transaction if SMS fails
            }
        }

        DB::commit();
        return redirect()->route('staff.index')->with('success', 'Staff created successfully.');
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('Staff creation failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'input' => $request->all(),
        ]);
        return back()->withInput()->with('error', 'Error creating staff: ' . $e->getMessage());
    }
}

    
    public function show($id)
    {
        $staff = Staff::with(['meta', 'user.roles', 'supervisor', 'category', 'department', 'jobTitle'])->findOrFail($id);
        return view('staff.show', compact('staff'));
    }

    public function edit($id)
    {
        $staff        = Staff::with('meta', 'user.roles', 'statutoryExemptions', 'supervisors', 'bank', 'bankBranch')->findOrFail($id);
        $supervisors  = Staff::where('status', 'active')
            ->where('id', '!=', $id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
        $categories   = StaffCategory::all();
        $departments  = Department::all();
        $jobTitles    = JobTitle::all();
        $customFields = CustomField::where('module','staff')->get();
        $spatieRoles  = Role::all();
        $banks        = \App\Models\Bank::active()->with(['branches' => fn ($q) => $q->active()->orderBy('name')])->orderBy('sort_order')->orderBy('name')->get();

        $assignmentService = app(TeacherAssignmentService::class);
        $showTeachingAssignments = $assignmentService->staffHasTeachingRole($staff);
        $streamSlots = collect();
        $subjectsBySlot = [];
        $selectedSlotKeys = [];
        $slotData = [];

        if ($showTeachingAssignments) {
            $streamSlots = $assignmentService->getStreamSlots();
            $assignments = $assignmentService->getAssignmentsForStaff($staff->id);
            $selectedSlotKeys = collect($assignments['slots'])->pluck('key')->all();
            $slotData = collect($assignments['slots'])->keyBy('key')->all();
            foreach ($streamSlots as $slot) {
                $subjectsBySlot[$slot->key] = $assignmentService
                    ->getSubjectsForSlot($slot->classroom_id, $slot->stream_id)
                    ->all();
            }
        }

        return view('staff.edit', compact(
            'staff','supervisors','categories','departments','jobTitles','customFields','spatieRoles','banks',
            'showTeachingAssignments','streamSlots','subjectsBySlot','selectedSlotKeys','slotData'
        ));
    }

    public function update(Request $request, $id)
    {
        $staff = Staff::with('user')->findOrFail($id);
        $user  = $staff->user;

        $request->merge([
            'biometric_emp_code' => $request->filled('biometric_emp_code')
                ? trim((string) $request->biometric_emp_code)
                : null,
        ]);

        $request->validate([
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',

            // ignore the current User and Staff during unique check
            'work_email'   => 'required|email|unique:users,email,'.$user->id.'|unique:staff,work_email,'.$staff->id,

            'personal_email' => 'nullable|email',
            'id_number'    => 'required|unique:staff,id_number,'.$staff->id,
            'phone_number' => 'required',
            'department_id'     => 'nullable|exists:departments,id',
            'job_title_id'      => 'nullable|exists:job_titles,id',
            'staff_category_id' => 'nullable|exists:staff_categories,id',
            'supervisor_id'     => 'nullable|exists:staff,id',
            'supervisor_ids'    => 'nullable|array',
            'supervisor_ids.*'  => 'exists:staff,id',
            'spatie_role_ids'   => 'nullable|array',
            'spatie_role_ids.*' => 'integer|exists:roles,id',
            'emergency_contact_relationship' => 'nullable|string|max:100',
            'residential_address' => 'nullable|string|max:255',
            'hire_date' => 'nullable|date',
            'termination_date' => 'nullable|date|after_or_equal:hire_date',
            'employment_status' => 'nullable|in:active,on_leave,terminated,suspended',
            'employment_type' => 'nullable|in:full_time,part_time,contract,intern',
            'contract_start_date' => 'nullable|date',
            'contract_end_date' => 'nullable|date|after_or_equal:contract_start_date',
            'basic_salary' => 'nullable|numeric|min:0',
            'max_lessons_per_week' => 'nullable|integer|min:0',
            'payment_method' => 'nullable|in:bank,mpesa',
            'bank_id' => 'nullable|exists:banks,id',
            'bank_branch_id' => 'nullable|exists:bank_branches,id',
            'biometric_emp_code' => 'nullable|string|max:32|unique:staff,biometric_emp_code,'.$staff->id,
            'statutory_exemptions' => 'nullable|array',
            'statutory_exemptions.*' => 'in:nssf,nhif,shif,housing_levy,paye',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png|max:2048',
            'date_of_birth' => 'nullable|date',
        ]);

        // Validate supervisor hierarchy (prevent circular references and self-supervision)
        if ($request->filled('supervisor_id')) {
            $supervisorId = $request->supervisor_id;
            if ($supervisorId == $staff->id) {
                return back()->withInput()->with('error', 'A staff member cannot be their own supervisor.');
            }
            // Check for circular reference (if supervisor's supervisor chain includes this staff)
            $supervisor = Staff::find($supervisorId);
            if ($supervisor && $supervisor->supervisor_id == $staff->id) {
                return back()->withInput()->with('error', 'Circular supervisor relationship detected. Please choose a different supervisor.');
            }
        }

        DB::beginTransaction();
        try {
            // sync email on users
            $user->update(['email' => $request->work_email]);

            // Sync system roles (multiple allowed). Always apply when editing so unchecked roles are removed.
            $roleNames = $this->resolveSpatieRoleNames($request->input('spatie_role_ids', []));
            $user->syncRoles($roleNames);

            // update staff profile
            $staffData = $request->only([
                'first_name','middle_name','last_name',
                'work_email','personal_email','phone_number','id_number',
                'date_of_birth','gender','marital_status',
                'basic_salary','max_lessons_per_week',
                'residential_address',
                'emergency_contact_name','emergency_contact_relationship','emergency_contact_phone',
                'kra_pin','nssf','nhif','bank_name','bank_branch','bank_account','bank_id','bank_branch_id','payment_method',
                'department_id','job_title_id','supervisor_id','staff_category_id',
                'hire_date','termination_date','employment_status','employment_type',
                'contract_start_date','contract_end_date',
                'biometric_emp_code',
            ]);
            $staffData = \App\Support\StaffBankSync::apply($staffData);
            $staffData['biometric_emp_code'] = filled($staffData['biometric_emp_code'] ?? null)
                ? trim((string) $staffData['biometric_emp_code'])
                : null;
            $staffData['biometric_exempt'] = $request->boolean('biometric_exempt');
            $phoneService = app(\App\Services\PhoneNumberService::class);
            $staffData['phone_number'] = $phoneService->formatWithCountryCode($staffData['phone_number'] ?? null, '+254');
            $staffData['emergency_contact_phone'] = $phoneService->formatWithCountryCode($staffData['emergency_contact_phone'] ?? null, '+254');
            if (empty($staffData['payment_method'])) {
                $staffData['payment_method'] = 'bank';
            }
            $staffData = $this->withoutPayFields($staffData);

            if ($request->hasFile('photo')) {
                // Delete old photo if exists
                if ($staff->photo && storage_public()->exists($staff->photo)) {
                    storage_public()->delete($staff->photo);
                }
                
                // Store new photo
                $staffData['photo'] = $request->file('photo')->store('staff_photos', config('filesystems.public_disk', 'public'));
            }

            $staff->update($staffData);
            $this->syncStaffSupervisorsFromRequest($staff, $request);
            $userId = auth()->id();
            $this->logPhoneNormalization(Staff::class, $staff->id, 'phone_number', $staff->getOriginal('phone_number'), $staffData['phone_number'] ?? null, '+254', 'staff_update', $userId);
            $this->logPhoneNormalization(Staff::class, $staff->id, 'emergency_contact_phone', $staff->getOriginal('emergency_contact_phone'), $staffData['emergency_contact_phone'] ?? null, '+254', 'staff_update', $userId);

            if (\App\Support\NavAccess::canSeeSalaries()) {
                $this->syncStatutoryExemptions($staff, $request->input('statutory_exemptions', []));
            }

            // handle custom fields
            if ($request->has('custom_fields')) {
                foreach ($request->custom_fields as $key => $value) {
                    $staff->meta()->updateOrCreate(
                        ['field_key' => $key],
                        ['field_value' => $value]
                    );
                }
            }

            // Update salary structure if basic_salary is provided
            if (\App\Support\NavAccess::canSeeSalaries() && $request->filled('basic_salary')) {
                \App\Models\SalaryStructure::updateOrCreate(
                    [
                        'staff_id' => $staff->id,
                        'is_active' => true,
                    ],
                    [
                        'basic_salary' => $request->basic_salary,
                        'housing_allowance' => 0,
                        'transport_allowance' => 0,
                        'medical_allowance' => 0,
                        'other_allowances' => 0,
                        'effective_from' => now()->startOfMonth(),
                        'is_active' => true,
                        'created_by' => auth()->id(),
                    ]
                )->calculateTotals()->save();
            }

            DB::commit();
            return redirect()->route('staff.index')->with('success', 'Staff updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Staff update failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'input' => $request->all(),
                'staff_id' => $id,
            ]);
            return back()->withInput()->with('error', 'Error updating staff: ' . $e->getMessage());
        }
    }

    public function showArchiveForm($id)
    {
        $staff = Staff::with('user.roles')->findOrFail($id);
        if ($staff->status === 'archived') {
            return redirect()->route('staff.index')->with('error', 'This staff member is already archived.');
        }

        $releaseService = app(StaffTeachingAssignmentReleaseService::class);
        $assignmentSummary = $releaseService->summarize((int) $staff->id);

        $replacementCandidates = Staff::with('user')
            ->where('status', 'active')
            ->where('id', '!=', $staff->id)
            ->whereHas('user.roles', fn ($q) => $q->whereIn('name', TeacherAssignmentService::TEACHER_ROLE_NAMES))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        return view('staff.archive', compact('staff', 'assignmentSummary', 'replacementCandidates'));
    }

    public function archive(Request $request, $id)
    {
        $staff = Staff::findOrFail($id);
        if ($staff->status === 'archived') {
            return back()->with('error', 'This staff member is already archived.');
        }

        $request->validate([
            'assignment_action' => 'required|in:leave_blank,transfer',
            'replacement_staff_id' => 'nullable|integer|exists:staff,id|different:' . $staff->id,
            'termination_date' => 'required|date',
        ]);

        if ($request->assignment_action === 'transfer' && ! $request->filled('replacement_staff_id')) {
            return back()
                ->withInput()
                ->with('error', 'Select a replacement teacher to transfer assignments to.');
        }

        $replacementId = $request->assignment_action === 'transfer'
            ? (int) $request->replacement_staff_id
            : null;

        $releaseService = app(StaffTeachingAssignmentReleaseService::class);
        $result = $releaseService->release((int) $staff->id, $replacementId);

        $staff->update([
            'status' => 'archived',
            'termination_date' => $request->input('termination_date'),
            'employment_status' => 'terminated',
        ]);

        $total = array_sum($result['summary']);
        if ($total === 0) {
            $message = $staff->full_name . ' has been archived.';
        } elseif ($result['transferred']) {
            $replacement = Staff::find($replacementId);
            $message = $staff->full_name . ' archived. ' . $total . ' teaching assignment(s) transferred to '
                . ($replacement?->full_name ?? 'the selected teacher') . '.';
        } else {
            $message = $staff->full_name . ' archived. ' . $total . ' teaching assignment(s) left unassigned.';
        }

        return redirect()->route('staff.index')->with('success', $message);
    }

    public function restore($id)
    {
        Staff::where('id', $id)->update([
            'status' => 'active',
            'employment_status' => 'active',
        ]);
        return back()->with('success', 'Staff restored');
    }

    public function showUploadForm()
    {
        return view('staff.upload');
    }

    public function handleUpload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        $import = new \App\Imports\StaffImport;
        Excel::import($import, $request->file('file'));

        return redirect()->route('staff.index')
            ->with('success', "{$import->successCount} staff imported.")
            ->with('errors', $import->errorMessages);
    }
        public function template()
    {
        return Excel::download(new StaffTemplateExport, 'staff_template.xlsx');
    }

    public function uploadParse(Request $request)
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv']);

        $sheets = \Maatwebsite\Excel\Facades\Excel::toCollection(new StaffImportPreviewOnly, $request->file('file'));
        $rows = $sheets->first();
        if (!$rows || $rows->count() < 2) {
            return back()->with('error','The file appears empty.');
        }

        // Drop header
        $rows->shift();

        // Prepare compact preview rows
        // Detect format: Check if first column looks like staff_id (empty or numeric/alphanumeric) vs first_name (text)
        // New template: 0=staff_id, 1=first_name, 2=middle_name, 3=last_name, 4=work_email, 5=personal_email, 6=phone_number, 7=id_number
        // Old template: 0=first_name, 1=middle_name, 2=last_name, 3=work_email, 4=personal_email, 5=phone_number, 6=id_number
        $preview = [];
        $hasStaffIdColumn = false;
        
        // Check first row to detect format
        if (!empty($rows)) {
            $firstRow = $rows->first();
            // If index 0 is empty or looks like an ID, and index 1 looks like a name, assume staff_id column exists
            $col0 = trim((string)($firstRow[0] ?? ''));
            $col1 = trim((string)($firstRow[1] ?? ''));
            if (empty($col0) || preg_match('/^(STAFF|RKS|EMP|\d+)$/i', $col0)) {
                if (!empty($col1) && !filter_var($col1, FILTER_VALIDATE_EMAIL)) {
                    $hasStaffIdColumn = true;
                }
            }
        }
        
        foreach ($rows as $r) {
            if ($hasStaffIdColumn) {
                // New format with staff_id at index 0
                $preview[] = [
                    'first_name'  => trim((string)($r[1] ?? '')),
                    'middle_name' => trim((string)($r[2] ?? '')),
                    'last_name'   => trim((string)($r[3] ?? '')),
                    'work_email'  => trim((string)($r[4] ?? '')),
                    'personal_email' => trim((string)($r[5] ?? '')),
                    'phone_number'=> trim((string)($r[6] ?? '')),
                    'id_number'   => trim((string)($r[7] ?? '')),
                    'department_guess' => trim((string)($r[21] ?? '')),
                    'job_title_guess'  => trim((string)($r[22] ?? '')),
                    'category_guess'   => trim((string)($r[23] ?? '')),
                    'supervisor_staff_id_guess' => trim((string)($r[24] ?? '')),
                    'spatie_role_guess'         => trim((string)($r[25] ?? '')),
                    'raw' => (array) $r,
                ];
            } else {
                // Old format without staff_id (starts with first_name at index 0)
                $preview[] = [
                    'first_name'  => trim((string)($r[0] ?? '')),
                    'middle_name' => trim((string)($r[1] ?? '')),
                    'last_name'   => trim((string)($r[2] ?? '')),
                    'work_email'  => trim((string)($r[3] ?? '')),
                    'personal_email' => trim((string)($r[4] ?? '')),
                    'phone_number'=> trim((string)($r[5] ?? '')),
                    'id_number'   => trim((string)($r[6] ?? '')),
                    'department_guess' => trim((string)($r[20] ?? '')),
                    'job_title_guess'  => trim((string)($r[21] ?? '')),
                    'category_guess'   => trim((string)($r[22] ?? '')),
                    'supervisor_staff_id_guess' => trim((string)($r[23] ?? '')),
                    'spatie_role_guess'         => trim((string)($r[24] ?? '')),
                    'raw' => (array) $r,
                ];
            }
        }

        session([
            'staff_upload_rows' => $preview,
            'staff_upload_time' => now()->toISOString(),
        ]);

        return view('staff.upload_verify', [
            'rows'        => $preview,
            'departments' => Department::orderBy('name')->get(),
            'jobTitles'   => JobTitle::orderBy('name')->get(),
            'categories'  => StaffCategory::orderBy('name')->get(),
            'supervisors' => \App\Models\Staff::where('status', 'active')->orderBy('first_name')->get(['id','staff_id','first_name','last_name']),
            'roles'       => Role::orderBy('name')->get(),
        ]);
    }

    public function uploadCommit(Request $request)
    {
        $rows = session('staff_upload_rows', []);
        if (empty($rows)) {
            return redirect()->route('staff.upload.form')->with('error','Upload session expired. Please upload again.');
        }

        // Bulk assignment options (apply to all rows if set)
        $bulkDepartmentId = $request->input('bulk_department_id');
        $bulkJobTitleId = $request->input('bulk_job_title_id');
        $bulkCategoryId = $request->input('bulk_staff_category_id');
        $bulkRoleName = $request->input('bulk_spatie_role_name');
        $bulkSupervisorId = $request->input('bulk_supervisor_id');

        $deptIds   = $request->input('department_id', []);
        $jobIds    = $request->input('job_title_id', []);
        $catIds    = $request->input('staff_category_id', []);
        $supIds    = $request->input('supervisor_id', []);
        $roleNames = $request->input('spatie_role_name', []);
        $roleNamesMulti = $request->input('spatie_role_names', []);

        $success = 0;
        $errors  = [];
        $errorDetails = [];

        foreach ($rows as $i => $r) {
            try {
                // Use bulk assignment if provided, otherwise use row-specific
                $deptId = $bulkDepartmentId ?: ($deptIds[$i] ?? null);
                $jobId = $bulkJobTitleId ?: ($jobIds[$i] ?? null);
                $catId = $bulkCategoryId ?: ($catIds[$i] ?? null);
                $supId = $bulkSupervisorId ?: ($supIds[$i] ?? null);

                $rowRoles = $roleNamesMulti[$i] ?? [];
                if (!is_array($rowRoles)) {
                    $rowRoles = $rowRoles ? [$rowRoles] : [];
                }
                if ($bulkRoleName) {
                    $roleName = $bulkRoleName;
                } elseif (!empty($rowRoles)) {
                    $roleName = implode(', ', array_filter(array_map('trim', $rowRoles)));
                } else {
                    $roleName = $roleNames[$i] ?? '';
                }

                // Build a single "sheet row" compatible with your StaffImport
                // Create array with all 26 indices (0-25) to match Excel columns
                $rowArray = array_fill(0, 26, '');
                $rowArray[0] = ''; // staff_id (let generator create)
                $rowArray[1] = $r['first_name'] ?? '';
                $rowArray[2] = $r['middle_name'] ?? '';
                $rowArray[3] = $r['last_name'] ?? '';
                $rowArray[4] = $r['work_email'] ?? '';
                $rowArray[5] = $r['personal_email'] ?? '';
                $rowArray[6] = $r['phone_number'] ?? '';
                $rowArray[7] = $r['id_number'] ?? '';
                // 8-20 are empty (other fields)
                $rowArray[21] = $deptId ? optional(Department::find($deptId))->name : '';
                $rowArray[22] = $jobId ? optional(JobTitle::find($jobId))->name : '';
                $rowArray[23] = $catId ? optional(StaffCategory::find($catId))->name : '';
                $rowArray[24] = $supId ? optional(\App\Models\Staff::find($supId))->staff_id : '';
                $rowArray[25] = $roleName;
                
                $row = collect($rowArray);

                // Validate required fields before import
                if (empty($rowArray[1]) || empty($rowArray[3]) || empty($rowArray[4]) || empty($rowArray[6]) || empty($rowArray[7])) {
                    throw new \RuntimeException("Missing required fields: first_name, last_name, work_email, phone_number, or id_number");
                }

                // Call your existing StaffImport on just this row (without header)
                $import = new \App\Imports\StaffImport;
                // Create a collection with a dummy header and the actual row
                $import->collection(collect([
                    collect([]), // dummy header
                    $row
                ]));

                if (!empty($import->errorMessages)) {
                    throw new \RuntimeException(implode('; ', $import->errorMessages));
                }
                $success += $import->successCount;
            } catch (\Throwable $e) {
                $rowNum = $i + 2; // +2 because Excel rows start at 1 and we skip header
                $errorMsg = "Row {$rowNum} ({$r['first_name']} {$r['last_name']}): " . $e->getMessage();
                $errors[] = $errorMsg;
                $errorDetails[] = [
                    'row' => $rowNum,
                    'name' => ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''),
                    'email' => $r['work_email'] ?? '',
                    'error' => $e->getMessage(),
                    'trace' => config('app.debug') ? $e->getTraceAsString() : null,
                ];
                Log::error('Staff import error', [
                    'row' => $rowNum,
                    'data' => $r,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        session()->forget(['staff_upload_rows','staff_upload_time']);

        $message = "$success staff imported successfully.";
        if (!empty($errors)) {
            $message .= " " . count($errors) . " row(s) failed. Check errors below.";
        }

        return redirect()->route('staff.index')
            ->with('success', $message)
            ->with('errors', $errors)
            ->with('error_details', $errorDetails);
    }
    private function withoutPayFields(array $staffData): array
    {
        if (\App\Support\NavAccess::canSeeSalaries()) {
            return $staffData;
        }

        foreach ([
            'basic_salary',
            'kra_pin',
            'nssf',
            'nhif',
            'bank_name',
            'bank_branch',
            'bank_account',
            'bank_id',
            'bank_branch_id',
            'payment_method',
        ] as $field) {
            unset($staffData[$field]);
        }

        return $staffData;
    }

    public function bankBranches(Request $request)
    {
        $request->validate([
            'bank_id' => 'required|exists:banks,id',
        ]);

        $branches = \App\Models\BankBranch::query()
            ->where('bank_id', (int) $request->bank_id)
            ->active()
            ->orderBy('name')
            ->get(['id', 'label', 'code', 'name']);

        return response()->json([
            'branches' => $branches,
        ]);
    }

    private function syncStatutoryExemptions(Staff $staff, array $requestedCodes = []): void
    {
        $codes = collect($requestedCodes)
            ->map(fn ($code) => strtolower($code))
            ->filter(fn ($code) => in_array($code, $this->statutoryDeductionCodes, true))
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            $staff->statutoryExemptions()->delete();
            return;
        }

        $staff->statutoryExemptions()
            ->whereNotIn('deduction_code', $codes)
            ->delete();

        foreach ($codes as $code) {
            $staff->statutoryExemptions()->firstOrCreate([
                'deduction_code' => $code,
            ]);
        }
    }

    private function logPhoneNormalization(
        string $modelType,
        ?int $modelId,
        string $field,
        ?string $oldValue,
        ?string $newValue,
        ?string $countryCode,
        string $source,
        ?int $userId
    ): void {
        app(\App\Services\PhoneNumberNormalizationLogger::class)
            ->logIfChanged($modelType, $modelId, $field, $oldValue, $newValue, $countryCode, $source, $userId);
    }

    /**
     * Resend login credentials to staff member.
     * Re-applies the shared password (ID number by default) so the message matches login,
     * and can optionally set a fresh app PIN when requested.
     */
    public function resendCredentials(Request $request, $id)
    {
        $staff = Staff::with('user')->findOrFail($id);
        $user = $staff->user;

        if (! $user) {
            return back()->with('error', 'Staff member does not have a user account.');
        }

        $request->validate([
            'reset_pin' => 'nullable|boolean',
            'include_pin' => 'nullable|boolean',
        ]);

        try {
            $passwordPlain = filled($staff->id_number) ? (string) $staff->id_number : Str::random(8);
            $user->update([
                'password' => Hash::make($passwordPlain),
                'must_change_password' => true,
            ]);

            $pinPlain = null;
            $pinNote = null;
            $shouldResetPin = $request->boolean('reset_pin') || $request->boolean('include_pin');
            $pinAlreadySet = Schema::hasColumn('users', 'unlock_pin_hash')
                && filled($user->unlock_pin_hash);

            if ($shouldResetPin && Schema::hasColumn('users', 'unlock_pin_hash')) {
                $pinPlain = $this->generateStaffAppPin();
                $user->forceFill([
                    'unlock_pin_hash' => Hash::make($pinPlain),
                    'unlock_pin_set_at' => now(),
                ])->saveQuietly();
            } elseif ($pinAlreadySet) {
                $pinNote = 'Your existing app PIN still works for quick login.';
            }

            $result = $this->dispatchStaffCredentialMessages(
                $staff,
                $user->fresh(),
                $passwordPlain,
                'credentials',
                $pinPlain,
                $pinNote
            );

            if ($result['sent']) {
                $message = 'Login credentials have been resent successfully.';
                if ($pinPlain) {
                    $message .= ' A new app PIN was included.';
                } elseif ($pinNote) {
                    $message .= ' Existing app PIN remains unchanged.';
                }
                if ($result['warnings'] !== []) {
                    $message .= ' Note: '.implode(' ', $result['warnings']);
                }
                if ($result['errors'] !== []) {
                    $message .= ' However, some notifications failed: '.implode(', ', $result['errors']);
                }

                return back()
                    ->with('success', $message)
                    ->with('staff_temp_password', $passwordPlain)
                    ->with('staff_temp_pin', $pinPlain);
            }

            $errorMsg = 'Failed to resend credentials.';
            if ($result['errors'] !== []) {
                $errorMsg .= ' '.implode(', ', $result['errors']);
            }
            if ($result['warnings'] !== []) {
                $errorMsg .= ' '.implode(' ', $result['warnings']);
            }

            return back()->with('error', $errorMsg);
        } catch (\Throwable $e) {
            Log::error('Failed to resend credentials to staff', [
                'staff_id' => $staff->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'Error resending credentials: '.$e->getMessage());
        }
    }

    /**
     * Reset staff password (admin only)
     */
    public function resetPassword(Request $request, $id)
    {
        $staff = Staff::with('user')->findOrFail($id);
        $user = $staff->user;

        if (! $user) {
            return back()->with('error', 'Staff member does not have a user account. Cannot reset password.');
        }

        $request->validate([
            'new_password' => 'nullable|string|min:6',
            'password_option' => 'required|in:id_number,random,custom',
            'reset_pin' => 'nullable|boolean',
            'include_pin' => 'nullable|boolean',
        ]);

        try {
            $passwordOption = $request->input('password_option');

            if ($passwordOption === 'custom' && $request->filled('new_password')) {
                $newPassword = (string) $request->new_password;
            } elseif ($passwordOption === 'id_number' && $staff->id_number) {
                $newPassword = (string) $staff->id_number;
            } elseif ($passwordOption === 'random') {
                $newPassword = Str::random(8);
            } else {
                return back()->with('error', 'Invalid password option or missing required data.');
            }

            $user->update([
                'password' => Hash::make($newPassword),
                'must_change_password' => true,
            ]);

            $pinPlain = null;
            $pinNote = null;
            $shouldResetPin = $request->boolean('reset_pin') || $request->boolean('include_pin');
            $pinAlreadySet = Schema::hasColumn('users', 'unlock_pin_hash')
                && filled($user->fresh()->unlock_pin_hash);

            if ($shouldResetPin && Schema::hasColumn('users', 'unlock_pin_hash')) {
                $pinPlain = $this->generateStaffAppPin();
                $user->forceFill([
                    'unlock_pin_hash' => Hash::make($pinPlain),
                    'unlock_pin_set_at' => now(),
                ])->saveQuietly();
            } elseif ($pinAlreadySet) {
                $pinNote = 'Your existing app PIN still works for quick login.';
            }

            $result = $this->dispatchStaffCredentialMessages(
                $staff,
                $user->fresh(),
                $newPassword,
                'reset',
                $pinPlain,
                $pinNote
            );

            $message = 'Password has been reset successfully.';
            if ($result['sent']) {
                $message .= ' The new password has been sent to the staff member.';
            }
            if ($pinPlain) {
                $message .= ' A new app PIN was included in the message.';
            } elseif ($pinNote) {
                $message .= ' Existing app PIN remains unchanged.';
            }
            if ($result['warnings'] !== []) {
                $message .= ' Note: '.implode(' ', $result['warnings']);
            }
            if ($result['errors'] !== []) {
                $message .= ' However, some notifications failed: '.implode(', ', $result['errors']);
            }

            Log::info('Admin reset password for staff', [
                'admin_id' => auth()->id(),
                'staff_id' => $staff->id,
                'staff_email' => $user->email,
            ]);

            return back()
                ->with('success', $message)
                ->with('staff_temp_password', $newPassword)
                ->with('staff_temp_pin', $pinPlain);
        } catch (\Throwable $e) {
            Log::error('Failed to reset password for staff', [
                'staff_id' => $staff->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->with('error', 'Error resetting password: '.$e->getMessage());
        }
    }

    /**
     * @return array{sent:bool,errors:list<string>,warnings:list<string>}
     */
    private function dispatchStaffCredentialMessages(
        Staff $staff,
        User $user,
        string $passwordPlain,
        string $purpose = 'reset',
        ?string $pinPlain = null,
        ?string $pinNote = null,
    ): array {
        $vars = $this->staffCredentialTemplateVars($staff, $user, $passwordPlain, $pinPlain, $pinNote);
        [$emailTpl, $smsTpl] = $this->resolveStaffCredentialTemplates($purpose);

        $sent = false;
        $errors = [];
        $warnings = [];

        if ($emailTpl && $user->email) {
            try {
                $subject = $this->fillTemplate(
                    $emailTpl->subject ?? ($purpose === 'reset' ? 'Password Reset - '.config('app.name') : 'Login credentials - '.config('app.name')),
                    $vars
                );
                $body = $this->fillTemplate((string) $emailTpl->content, $vars);
                if ($pinPlain || $pinNote) {
                    $body = rtrim($body)."\n\n".$this->pinMessageLine($pinPlain, $pinNote);
                }
                $this->comm->sendEmail(
                    'staff',
                    $staff->id,
                    $user->email,
                    $subject,
                    $body,
                    $emailTpl->attachment ?? null
                );
                $sent = true;
            } catch (\Throwable $e) {
                $errors[] = 'Email: '.$e->getMessage();
                Log::warning('Failed to send staff credential email', [
                    'staff_id' => $staff->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }
        } elseif (! $user->email) {
            $warnings[] = 'Email not available for this staff member.';
        } else {
            $warnings[] = 'Email template not found.';
        }

        $phone = $staff->phone_number ?: $user->phone_number;
        if ($smsTpl && $phone) {
            try {
                $phoneService = app(\App\Services\PhoneNumberService::class);
                $smsPhone = $phoneService->formatWithCountryCode($phone, '+254');
                $smsBody = $this->fillTemplate((string) $smsTpl->content, $vars);
                if ($pinPlain || $pinNote) {
                    $smsBody = rtrim($smsBody)."\n".$this->pinMessageLine($pinPlain, $pinNote);
                }
                // Guard against leftover unreplaced placeholders (invalid messages).
                if (preg_match('/\{\{[a-z_]+\}\}/i', $smsBody)) {
                    $smsBody = $this->defaultStaffCredentialSmsBody($vars, $purpose);
                }
                $smsTitle = $smsTpl->title
                    ? $this->fillTemplate((string) $smsTpl->title, $vars)
                    : ($purpose === 'reset' ? 'Password Reset - '.config('app.name') : 'Login credentials');
                $smsResult = $this->comm->sendSMS('staff', $staff->id, $smsPhone, $smsBody, $smsTitle);
                if ($smsResult['success'] ?? false) {
                    $sent = true;
                } else {
                    $errors[] = 'SMS: '.($smsResult['error'] ?? 'Failed to send SMS');
                }
            } catch (\Throwable $e) {
                $errors[] = 'SMS: '.$e->getMessage();
                Log::warning('Failed to send staff credential SMS', [
                    'staff_id' => $staff->id,
                    'phone' => $phone,
                    'error' => $e->getMessage(),
                ]);
            }
        } elseif (! $phone) {
            $warnings[] = 'Phone number not available for this staff member.';
        } else {
            // No SMS template — still send a correct plaintext fallback.
            try {
                $phoneService = app(\App\Services\PhoneNumberService::class);
                $smsPhone = $phoneService->formatWithCountryCode($phone, '+254');
                $smsBody = $this->defaultStaffCredentialSmsBody($vars, $purpose);
                if ($pinPlain || $pinNote) {
                    $smsBody = rtrim($smsBody)."\n".$this->pinMessageLine($pinPlain, $pinNote);
                }
                $smsResult = $this->comm->sendSMS(
                    'staff',
                    $staff->id,
                    $smsPhone,
                    $smsBody,
                    $purpose === 'reset' ? 'Password Reset' : 'Login credentials'
                );
                if ($smsResult['success'] ?? false) {
                    $sent = true;
                } else {
                    $errors[] = 'SMS: '.($smsResult['error'] ?? 'Failed to send SMS');
                }
            } catch (\Throwable $e) {
                $warnings[] = 'SMS template not found.';
                $errors[] = 'SMS: '.$e->getMessage();
            }
        }

        return compact('sent', 'errors', 'warnings');
    }

    /**
     * @return array{0:?CommunicationTemplate,1:?CommunicationTemplate}
     */
    private function resolveStaffCredentialTemplates(string $purpose): array
    {
        if ($purpose === 'reset' || $purpose === 'credentials') {
            $emailTpl = CommunicationTemplate::where('code', 'password_reset_staff')->where('type', 'email')->first()
                ?? CommunicationTemplate::where('code', 'password_reset_staff')->first()
                ?? CommunicationTemplate::where('code', 'staff_welcome_email')->first();
            // SMS may share the same unique `code` as email on some DBs — prefer type=sms, else fallback body.
            $smsTpl = CommunicationTemplate::where('code', 'password_reset_staff')->where('type', 'sms')->first()
                ?? CommunicationTemplate::where('code', 'password_reset_staff_sms')->first();

            return [$emailTpl, $smsTpl];
        }

        return [
            CommunicationTemplate::where('code', 'staff_welcome_email')->first(),
            CommunicationTemplate::where('code', 'staff_welcome_sms')->first(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function staffCredentialTemplateVars(
        Staff $staff,
        User $user,
        string $passwordPlain,
        ?string $pinPlain = null,
        ?string $pinNote = null,
    ): array {
        $schoolName = DB::table('settings')->where('key', 'school_name')->value('value')
            ?? config('app.name', 'School');
        $appUrl = (string) config('app.url');
        $login = (string) ($user->email ?: $user->phone_number ?: '');

        return [
            'staff_name' => (string) $user->name,
            'school_name' => (string) $schoolName,
            'app_url' => $appUrl,
            'login_email' => $login,
            'temporary_password' => $passwordPlain,
            'staff_role' => (string) ($staff->jobTitle->name ?? $staff->category->name ?? 'Staff Member'),
            'name' => (string) $user->name,
            'login' => $login,
            'password' => $passwordPlain,
            'staff_id' => (string) ($staff->staff_id ?? ''),
            'pin' => (string) ($pinPlain ?? ''),
            'app_pin' => (string) ($pinPlain ?? ''),
            'pin_note' => (string) ($pinNote ?? ''),
        ];
    }

    private function defaultStaffCredentialSmsBody(array $vars, string $purpose): string
    {
        $school = $vars['school_name'] ?? config('app.name', 'School');
        $login = $vars['login'] ?? '';
        $password = $vars['password'] ?? '';
        $name = $vars['name'] ?? 'Staff';
        $intro = $purpose === 'reset'
            ? 'Your password has been reset.'
            : 'Your staff login credentials:';

        return "Dear {$name},\n\n{$intro}\nLogin: {$login}\nPassword: {$password}\n\nPlease change your password after logging in.\n\n{$school}";
    }

    private function pinMessageLine(?string $pinPlain, ?string $pinNote): string
    {
        if ($pinPlain) {
            return 'App PIN: '.$pinPlain.' (use this for quick unlock in the app).';
        }

        return $pinNote ?: '';
    }

    private function generateStaffAppPin(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function fillTemplate(string $content, array $vars): string
    {
        // supports both {key} and {{key}} placeholders (for seeder compatibility)
        $result = $content;
        foreach ($vars as $key => $value) {
            // Replace {{key}} format (seeder style)
            $result = str_replace('{{'.$key.'}}', (string) $value, $result);
            // Replace {key} format (legacy style)
            $result = str_replace('{'.$key.'}', (string) $value, $result);
        }

        return $result;
    }

    /**
     * Bulk assign supervisor to multiple staff members
     */
    public function bulkAssignSupervisor(Request $request)
    {
        $request->validate([
            'staff_ids' => 'required|array',
            'staff_ids.*' => 'exists:staff,id',
            'supervisor_id' => 'required|exists:staff,id',
        ]);

        $supervisor = Staff::findOrFail($request->supervisor_id);
        $staffIds = $request->staff_ids;

        // Prevent self-supervision
        if (in_array($supervisor->id, $staffIds)) {
            return back()->with('error', 'A staff member cannot be their own supervisor.');
        }

        // Prevent circular references
        foreach ($staffIds as $staffId) {
            if ($staffId == $supervisor->id) {
                continue;
            }
            $staff = Staff::find($staffId);
            if ($staff && $staff->supervisor_id == $staffId) {
                return back()->with('error', "Circular supervisor relationship detected for {$staff->full_name}. Please resolve manually.");
            }
        }

        $updated = 0;
        foreach ($staffIds as $staffId) {
            if ((int) $staffId === (int) $supervisor->id) {
                continue;
            }
            $staff = Staff::find($staffId);
            if (! $staff) {
                continue;
            }
            if (! $staff->supervisor_id) {
                $staff->update(['supervisor_id' => $supervisor->id]);
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('staff_supervisor')) {
                $staff->supervisors()->syncWithoutDetaching([$supervisor->id]);
            }
            $updated++;
        }

        if ($updated > 0) {
            return back()->with('success', "Successfully assigned {$supervisor->full_name} as supervisor to {$updated} staff member(s).");
        }

        return back()->with('error', 'No staff members were updated.');
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    protected function syncStaffSupervisorsFromRequest(Staff $staff, $request): void
    {
        $ids = $request->input('supervisor_ids', []);
        if (! is_array($ids)) {
            $ids = [];
        }
        if ($request->filled('supervisor_id')) {
            $ids[] = (int) $request->supervisor_id;
        }
        if ($ids !== [] || $request->has('supervisor_ids') || $request->filled('supervisor_id')) {
            $staff->syncSupervisorAssignments($ids);
        }
    }

    /**
     * Resolve web-guard Spatie role names from selected role IDs.
     *
     * @param  array<int, mixed>  $roleIds
     * @return array<int, string>
     */
    protected function resolveSpatieRoleNames(array $roleIds): array
    {
        $ids = collect($roleIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        return Role::query()
            ->whereIn('id', $ids)
            ->where('guard_name', 'web')
            ->pluck('name')
            ->all();
    }
}
