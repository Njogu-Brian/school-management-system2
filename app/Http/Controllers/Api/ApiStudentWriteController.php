<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Academics\Classroom;
use App\Models\Academics\Stream;
use App\Models\DropOffPoint;
use App\Models\ParentInfo;
use App\Models\Setting;
use App\Models\Student;
use App\Models\ActivityLog;
use App\Models\StudentCategory;
use App\Services\FamilyLinkingService;
use App\Services\PhoneNumberService;
use App\Services\Students\StudentDuplicateDetector;
use App\Support\KemisProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile API: create/update students with multipart uploads (aligned with web StudentController).
 */
class ApiStudentWriteController extends Controller
{
    protected function assertCanManageStudents(Request $request): void
    {
        $user = $request->user();
        if (! $user || ! $user->hasAnyRole([
            'Super Admin', 'Admin', 'Secretary', 'Director', 'Academic Administrator',
        ])) {
            abort(403, 'You do not have permission to manage students.');
        }
    }

    public function categories(Request $request)
    {
        $this->assertCanManageStudents($request);

        $rows = StudentCategory::orderBy('name')->get(['id', 'name', 'description']);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Get or create family profile update link (same URL as portal family-update/{token}).
     */
    public function profileUpdateLink(Request $request, int $id)
    {
        $user = $request->user();
        $student = Student::where('archive', 0)->where('is_alumni', false)->findOrFail($id);

        $isManager = $user && $user->hasAnyRole(['Super Admin', 'Admin', 'Secretary']);
        $canAccess = $user && method_exists($user, 'canAccessStudent') && $user->canAccessStudent($id);

        if (! $isManager && ! $canAccess) {
            abort(403, 'You do not have permission to open this profile update link.');
        }

        $link = get_or_create_profile_update_link_for_student($student->fresh());
        if (! $link) {
            return response()->json([
                'success' => false,
                'message' => 'Could not create a profile update link for this student.',
            ], 422);
        }

        $url = url('/family-update/'.$link->token);

        return response()->json([
            'success' => true,
            'data' => [
                'url' => $url,
                'token' => $link->token,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->assertCanManageStudents($request);

        if ($request->input('drop_off_point_id') === 'other') {
            $request->merge(['drop_off_point_id' => null]);
        }
        $streamId = $request->input('stream_id');
        if ($streamId === '' || $streamId === null || ! is_numeric($streamId) || (int) $streamId < 1) {
            $request->merge(['stream_id' => null]);
        }

        $request->validate(array_merge(
            KemisProfile::studentKemisValidationRules(),
            KemisProfile::parentKemisValidationRules(),
            KemisProfile::sharedContactValidationRules(),
            [
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'gender' => 'required|string',
            'dob' => 'required|date',
            'classroom_id' => 'required|exists:classrooms,id',
            'stream_id' => 'nullable|exists:streams,id',
            'category_id' => 'required|exists:student_categories,id',
            'trip_id' => 'nullable|exists:trips,id',
            'drop_off_point_id' => 'nullable|exists:drop_off_points,id',
            'drop_off_point_other' => 'nullable|string|max:255',
            'father_phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{4,15}$/'],
            'mother_phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{4,15}$/'],
            'guardian_phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{4,15}$/'],
            'father_whatsapp' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{4,15}$/'],
            'mother_whatsapp' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{4,15}$/'],
            'guardian_whatsapp' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]{4,15}$/'],
            'father_email' => 'nullable|email',
            'mother_email' => 'nullable|email',
            'guardian_email' => 'nullable|email',
            'guardian_relationship' => 'nullable|string|max:255',
            'marital_status' => 'nullable|in:married,single_parent,co_parenting',
            'school_notifications_muted_parent' => 'nullable|in:father,mother',
            'father_phone_country_code' => 'nullable|string|max:8',
            'mother_phone_country_code' => 'nullable|string|max:8',
            'guardian_phone_country_code' => 'nullable|string|max:8',
            'father_id_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'mother_id_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
            'has_allergies' => 'nullable|boolean',
            'allergies_notes' => 'nullable|string',
            'is_fully_immunized' => 'nullable|boolean',
            'nemis_number' => 'nullable|string',
            'knec_assessment_number' => 'nullable|string',
            'kcpe_kjsea_year' => 'nullable|integer|min:1990|max:'.(now()->year + 1),
            'admission_date' => 'nullable|date',
            'enrollment_year' => 'nullable|integer|min:2020|max:2035',
            'enrollment_term' => 'nullable|integer|in:1,2,3',
            'confirm_duplicate' => 'sometimes|boolean',
        ]));

        $parentName = ParentInfo::resolvedSlotName($request, 'father')
            ?: ParentInfo::resolvedSlotName($request, 'mother')
            ?: ParentInfo::resolvedSlotName($request, 'guardian');
        $parentPhone = $request->father_phone ?: $request->mother_phone ?: $request->guardian_phone;
        if (! $parentName || ! $parentPhone) {
            return response()->json([
                'success' => false,
                'message' => 'At least one parent/guardian name and a local phone number (digits only) is required.',
            ], 422);
        }

        $classroomId = (int) $request->classroom_id;
        $classroom = Classroom::withCount(['streams', 'primaryStreams'])->find($classroomId);
        $classroomHasStreams = $classroom && (($classroom->streams_count ?? 0) + ($classroom->primary_streams_count ?? 0)) > 0;
        if ($classroomHasStreams && ! $request->stream_id) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a stream for the chosen class.',
            ], 422);
        }

        $detector = app(StudentDuplicateDetector::class);
        $duplicateMatches = $detector->findAllMatches([
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'last_name' => $request->last_name,
            'dob' => $request->dob,
            'gender' => $request->gender,
            'nemis_number' => $request->nemis_number,
            'knec_assessment_number' => $request->knec_assessment_number,
            'admission_number' => $request->admission_number,
        ]);
        if ($duplicateMatches->isNotEmpty() && ! $request->boolean('confirm_duplicate')) {
            return response()->json([
                'success' => false,
                'code' => 'possible_duplicate',
                'message' => $detector->blockingMessage($duplicateMatches),
                'matches' => $duplicateMatches->map->toArray()->values(),
            ], 409);
        }

        $phone = app(PhoneNumberService::class);

        try {
            $student = DB::transaction(function () use ($request, $phone) {
                $fatherCountryCode = $phone->normalizeCountryCode($request->input('father_phone_country_code', '+254'));
                $motherCountryCode = $phone->normalizeCountryCode($request->input('mother_phone_country_code', '+254'));
                $guardianCountryCode = $phone->normalizeCountryCode($request->input('guardian_phone_country_code', '+254'));

                $parentData = [
                    'father_phone' => $phone->formatWithCountryCode($request->father_phone, $fatherCountryCode),
                    'father_whatsapp' => $phone->formatWithCountryCode($request->father_whatsapp, $fatherCountryCode),
                    'father_email' => $request->father_email,
                    'mother_phone' => $phone->formatWithCountryCode($request->mother_phone, $motherCountryCode),
                    'mother_whatsapp' => $phone->formatWithCountryCode($request->mother_whatsapp, $motherCountryCode),
                    'mother_email' => $request->mother_email,
                    'guardian_phone' => $phone->formatWithCountryCode($request->guardian_phone, $guardianCountryCode),
                    'guardian_whatsapp' => $phone->formatWithCountryCode($request->guardian_whatsapp, $guardianCountryCode),
                    'guardian_email' => $request->guardian_email,
                    'guardian_relationship' => $request->guardian_relationship,
                    'marital_status' => $request->marital_status,
                    'father_phone_country_code' => $fatherCountryCode,
                    'mother_phone_country_code' => $motherCountryCode,
                    'guardian_phone_country_code' => $guardianCountryCode,
                ];
                foreach (['father', 'mother', 'guardian'] as $slot) {
                    $parentData = array_merge($parentData, KemisProfile::parentIdentityAttributesFromInput($request->all(), $slot));
                }
                $linker = app(FamilyLinkingService::class);
                $matched = $linker->findMatchingParent($parentData);
                $parent = $matched ?: ParentInfo::create($parentData);

                $admissionNumber = $this->generateNextAdmissionNumber();

                $dropOffPointLabel = null;
                if ($request->filled('drop_off_point_other')) {
                    $dropOffPointLabel = $request->drop_off_point_other;
                } elseif ($request->filled('drop_off_point_id')) {
                    $dropOffPointLabel = optional(DropOffPoint::find($request->drop_off_point_id))->name;
                }

                $emergencyPhone = $phone->formatWithCountryCode(
                    $request->emergency_contact_phone,
                    $request->input('emergency_contact_country_code', '+254')
                );

                $studentData = array_merge($request->only([
                    'first_name', 'middle_name', 'last_name', 'gender', 'dob',
                    'classroom_id', 'stream_id', 'category_id',
                    'trip_id', 'drop_off_point_id', 'drop_off_point_other',
                    'has_allergies', 'allergies_notes', 'is_fully_immunized',
                    'emergency_contact_name',
                    'residential_area', 'preferred_hospital',
                    'nemis_number', 'knec_assessment_number', 'kcpe_kjsea_year',
                    'admission_date', 'enrollment_year', 'enrollment_term',
                ]), KemisProfile::studentKemisAttributesFromInput($request->all()));
                if (isset($studentData['gender'])) {
                    $studentData['gender'] = strtolower(trim((string) $studentData['gender']));
                }
                if (isset($studentData['stream_id']) && ($studentData['stream_id'] === '' || (int) ($studentData['stream_id'] ?? 0) < 1)) {
                    $studentData['stream_id'] = null;
                }
                if (empty($studentData['admission_date'])) {
                    $studentData['admission_date'] = now()->toDateString();
                } else {
                    $studentData['admission_date'] = \Carbon\Carbon::parse($studentData['admission_date'])->toDateString();
                }
                $studentData['enrollment_year'] = (int) ($studentData['enrollment_year']
                    ?? (function_exists('get_current_academic_year') ? (get_current_academic_year() ?? date('Y')) : date('Y')));
                $studentData['enrollment_term'] = (int) ($studentData['enrollment_term']
                    ?? (function_exists('get_current_term_number') ? (get_current_term_number() ?? 1) : 1));

                $student = Student::create(array_merge($studentData, [
                    'admission_number' => $admissionNumber,
                    'parent_id' => $parent->id,
                    'family_id' => null,
                    'drop_off_point' => $dropOffPointLabel,
                    'emergency_contact_phone' => $emergencyPhone,
                ]));

                // Auto-link siblings when parent contact already exists.
                $linker->ensureFamilyForStudentFromParent($student, $parent);

                if ($request->hasFile('photo')) {
                    $student->photo_path = $request->file('photo')->store('students/photos', config('filesystems.public_disk', 'public'));
                    $student->save();
                }

                $this->handleParentIdUploads($parent, $request);

                try {
                    \App\Services\FeePostingService::chargeFeesForNewStudent($student);
                } catch (\Throwable $e) {
                    Log::warning('API student create: fee posting failed: '.$e->getMessage(), ['student_id' => $student->id]);
                }

                return $student->fresh(['parent', 'classroom', 'stream', 'category']);
            });
        } catch (\Throwable $e) {
            Log::error('API student create failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create student: '.$e->getMessage(),
            ], 500);
        }

        $formatted = app(ApiStudentController::class)->serializeStudent($student);

        return response()->json([
            'success' => true,
            'data' => $formatted,
            'message' => 'Student created.',
        ], 201);
    }

    /**
     * Multipart-friendly update (use POST from mobile with FormData).
     */
    public function update(Request $request, int $id)
    {
        $this->assertCanManageStudents($request);

        $student = Student::with(['parent'])->findOrFail($id);

        if ($request->input('drop_off_point_id') === 'other') {
            $request->merge(['drop_off_point_id' => null]);
        }
        $streamId = $request->input('stream_id');
        if ($streamId === '' || $streamId === null || ! is_numeric($streamId) || (int) $streamId < 1) {
            $request->merge(['stream_id' => null]);
        }

        $this->normalizeLocalPhones($request);

        $request->validate(array_merge(
            KemisProfile::studentKemisValidationRules('', false),
            KemisProfile::parentKemisValidationRules(),
            KemisProfile::sharedContactValidationRules(false),
            [
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'gender' => 'required|string',
            'dob' => 'nullable|date',
            'classroom_id' => 'required|exists:classrooms,id',
            'stream_id' => 'nullable|exists:streams,id',
            'category_id' => 'required|exists:student_categories,id',
            'trip_id' => 'nullable|exists:trips,id',
            'drop_off_point_id' => 'nullable|exists:drop_off_points,id',
            'drop_off_point_other' => 'nullable|string|max:255',
            'father_phone' => ['nullable', 'string', 'max:50'],
            'mother_phone' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
            'father_whatsapp' => ['nullable', 'string', 'max:50'],
            'mother_whatsapp' => ['nullable', 'string', 'max:50'],
            'guardian_whatsapp' => ['nullable', 'string', 'max:50'],
            'father_email' => 'nullable|email',
            'mother_email' => 'nullable|email',
            'guardian_email' => 'nullable|email',
            'guardian_relationship' => 'nullable|string|max:255',
            'marital_status' => 'nullable|in:married,single_parent,co_parenting',
            'school_notifications_muted_parent' => 'nullable|in:father,mother',
            'father_id_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'mother_id_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
            'has_allergies' => 'nullable|boolean',
            'allergies_notes' => 'nullable|string',
            'is_fully_immunized' => 'nullable|boolean',
            'nemis_number' => 'nullable|string',
            'knec_assessment_number' => 'nullable|string',
            'kcpe_kjsea_year' => 'nullable|integer|min:1990|max:'.(now()->year + 1),
            'admission_date' => 'nullable|date',
            'enrollment_year' => 'nullable|integer|min:2020|max:2035',
            'enrollment_term' => 'nullable|integer|in:1,2,3',
            'father_phone_country_code' => 'nullable|string|max:8',
            'mother_phone_country_code' => 'nullable|string|max:8',
            'guardian_phone_country_code' => 'nullable|string|max:8',
        ]));

        $parentName = ParentInfo::resolvedSlotName($request, 'father')
            ?: ParentInfo::resolvedSlotName($request, 'mother')
            ?: ParentInfo::resolvedSlotName($request, 'guardian');
        $parentPhone = $request->father_phone ?: $request->mother_phone ?: $request->guardian_phone;
        if ((! $parentName || ! $parentPhone) && $student->parent) {
            $existing = $student->parent;
            $parentName = $parentName
                ?: ParentInfo::resolvedSlotName($existing->toArray(), 'father')
                ?: ParentInfo::resolvedSlotName($existing->toArray(), 'mother')
                ?: ParentInfo::resolvedSlotName($existing->toArray(), 'guardian');
            $parentPhone = $parentPhone
                ?: $existing->father_phone
                ?: $existing->mother_phone
                ?: $existing->guardian_phone;
        }
        if (! $parentName || ! $parentPhone) {
            return response()->json([
                'success' => false,
                'message' => 'At least one parent/guardian name and a local phone number (digits only) is required.',
            ], 422);
        }

        $classroomId = (int) $request->classroom_id;
        $classroom = Classroom::withCount(['streams', 'primaryStreams'])->find($classroomId);
        $classroomHasStreams = $classroom && (($classroom->streams_count ?? 0) + ($classroom->primary_streams_count ?? 0)) > 0;
        if ($classroomHasStreams && ! $request->stream_id) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a stream for the chosen class.',
            ], 422);
        }

        $phone = app(PhoneNumberService::class);

        $previousAdmissionDate = $student->admission_date?->toDateString();

        try {
            DB::transaction(function () use ($request, $student, $phone, $previousAdmissionDate) {
                $updateData = array_merge($request->only([
                    'first_name', 'middle_name', 'last_name', 'gender', 'dob',
                    'classroom_id', 'stream_id', 'category_id',
                    'trip_id', 'drop_off_point_id', 'drop_off_point_other',
                    'has_allergies', 'allergies_notes', 'is_fully_immunized',
                    'emergency_contact_name',
                    'residential_area', 'preferred_hospital',
                    'nemis_number', 'knec_assessment_number', 'kcpe_kjsea_year',
                    'admission_date', 'enrollment_year', 'enrollment_term',
                ]), KemisProfile::studentKemisAttributesFromInput($request->all()));
                if (isset($updateData['gender'])) {
                    $updateData['gender'] = strtolower(trim((string) $updateData['gender']));
                }
                if (isset($updateData['stream_id']) && ($updateData['stream_id'] === '' || (int) ($updateData['stream_id'] ?? 0) < 1)) {
                    $updateData['stream_id'] = null;
                }
                if (isset($updateData['dob']) && $updateData['dob'] === '') {
                    $updateData['dob'] = null;
                }
                if (! empty($updateData['admission_date'])) {
                    $updateData['admission_date'] = \Carbon\Carbon::parse($updateData['admission_date'])->toDateString();
                }
                if (array_key_exists('enrollment_year', $updateData) && ($updateData['enrollment_year'] === '' || $updateData['enrollment_year'] === null)) {
                    $updateData['enrollment_year'] = null;
                } elseif (! empty($updateData['enrollment_year'])) {
                    $updateData['enrollment_year'] = (int) $updateData['enrollment_year'];
                }
                if (array_key_exists('enrollment_term', $updateData) && ($updateData['enrollment_term'] === '' || $updateData['enrollment_term'] === null)) {
                    $updateData['enrollment_term'] = null;
                } elseif (! empty($updateData['enrollment_term'])) {
                    $updateData['enrollment_term'] = (int) $updateData['enrollment_term'];
                }

                $dropOffPointLabel = null;
                if ($request->filled('drop_off_point_other')) {
                    $dropOffPointLabel = $request->drop_off_point_other;
                } elseif ($request->filled('drop_off_point_id')) {
                    $dropOffPointLabel = optional(DropOffPoint::find($request->drop_off_point_id))->name;
                }
                $updateData['drop_off_point'] = $dropOffPointLabel;

                $updateData['emergency_contact_phone'] = $phone->formatWithCountryCode(
                    $request->emergency_contact_phone,
                    $request->input('emergency_contact_country_code', '+254')
                );

                $student->update($updateData);
                $student->refresh();

                if (array_key_exists('admission_date', $updateData) && $previousAdmissionDate !== $student->admission_date?->toDateString()) {
                    ActivityLog::log(
                        'update',
                        $student,
                        "Enrolment date changed for {$student->full_name} ({$student->admission_number}): {$previousAdmissionDate} → {$student->admission_date->toDateString()} (API)",
                        ['admission_date' => $previousAdmissionDate],
                        ['admission_date' => $student->admission_date->toDateString()]
                    );
                }

                if ($request->hasFile('photo')) {
                    if ($student->photo_path) {
                        storage_public()->delete($student->photo_path);
                    }
                    $student->photo_path = $request->file('photo')->store('students/photos', config('filesystems.public_disk', 'public'));
                    $student->save();
                }

                if ($student->parent) {
                    $fatherCountryCode = $phone->normalizeCountryCode($request->input('father_phone_country_code', '+254'));
                    $motherCountryCode = $phone->normalizeCountryCode($request->input('mother_phone_country_code', '+254'));
                    $guardianCountryCode = $phone->normalizeCountryCode($request->input('guardian_phone_country_code', '+254'));

                    $parentUpdate = [
                        'father_phone' => $phone->formatWithCountryCode($request->father_phone, $fatherCountryCode),
                        'father_whatsapp' => $phone->formatWithCountryCode($request->father_whatsapp, $fatherCountryCode),
                        'father_email' => $request->father_email,
                        'mother_phone' => $phone->formatWithCountryCode($request->mother_phone, $motherCountryCode),
                        'mother_whatsapp' => $phone->formatWithCountryCode($request->mother_whatsapp, $motherCountryCode),
                        'mother_email' => $request->mother_email,
                        'guardian_phone' => $phone->formatWithCountryCode($request->guardian_phone, $guardianCountryCode),
                        'guardian_whatsapp' => $phone->formatWithCountryCode($request->guardian_whatsapp, $guardianCountryCode),
                        'guardian_email' => $request->guardian_email,
                        'guardian_relationship' => $request->guardian_relationship,
                        'marital_status' => $request->marital_status,
                        'school_notifications_muted_parent' => $request->input('school_notifications_muted_parent') ?: null,
                        'father_phone_country_code' => $fatherCountryCode,
                        'mother_phone_country_code' => $motherCountryCode,
                        'guardian_phone_country_code' => $guardianCountryCode,
                    ];
                    foreach (['father', 'mother', 'guardian'] as $slot) {
                        $parentUpdate = array_merge($parentUpdate, KemisProfile::parentIdentityAttributesFromInput($request->all(), $slot));
                    }
                    $student->parent->update(array_intersect_key(
                        $parentUpdate,
                        array_flip(Schema::getColumnListing('parent_info'))
                    ));
                    $this->handleParentIdUploads($student->parent, $request);
                }
            });
        } catch (\Throwable $e) {
            Log::error('API student update failed: '.$e->getMessage(), ['student_id' => $id]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update student: '.$e->getMessage(),
            ], 500);
        }

        $student = $student->fresh(['parent', 'classroom', 'stream', 'category']);
        $formatted = app(ApiStudentController::class)->serializeStudent($student);

        return response()->json([
            'success' => true,
            'data' => $formatted,
            'message' => 'Student updated.',
        ]);
    }

    protected function generateNextAdmissionNumber(): string
    {
        // One series across the whole system (no padding, e.g. RKS77, RKS729)
        // Keep in sync with StudentController / OnlineAdmissionController and avoid collisions if counter drifted.
        $prefix = (string) Setting::get('student_id_prefix', 'RKS');
        $start = Setting::getInt('student_id_start', 1);

        $prefixLen = strlen($prefix);
        $maxNumeric = (int) \App\Models\Student::query()
            ->whereNotNull('admission_number')
            ->where('admission_number', 'like', $prefix.'%')
            ->selectRaw('MAX(CAST(SUBSTRING(admission_number, ?) AS UNSIGNED)) as m', [$prefixLen + 1])
            ->value('m');

        $currentCounter = Setting::getInt('student_id_counter', $start);
        if ($maxNumeric > 0 && $currentCounter < $maxNumeric) {
            Setting::setInt('student_id_counter', $maxNumeric);
        }

        for ($i = 0; $i < 20; $i++) {
            $counter = Setting::incrementValue('student_id_counter', 1, max($start, $maxNumeric));
            $candidate = $prefix.(string) $counter;
            if (! \App\Models\Student::query()->where('admission_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.(string) (time());
    }

    protected function handleParentIdUploads(ParentInfo $parent, Request $request): void
    {
        $updates = [];

        if ($request->hasFile('father_id_document')) {
            if ($parent->father_id_document) {
                storage_private()->delete($parent->father_id_document);
            }
            $updates['father_id_document'] = $request->file('father_id_document')->store('parent_ids', config('filesystems.private_disk', 'private'));
        }

        if ($request->hasFile('mother_id_document')) {
            if ($parent->mother_id_document) {
                storage_private()->delete($parent->mother_id_document);
            }
            $updates['mother_id_document'] = $request->file('mother_id_document')->store('parent_ids', config('filesystems.private_disk', 'private'));
        }

        if (! empty($updates)) {
            $parent->update($updates);
        }
    }

    /** Strip country-code formatting so mobile payloads pass local-phone checks. */
    protected function normalizeLocalPhones(Request $request): void
    {
        foreach ([
            'father_phone', 'mother_phone', 'guardian_phone',
            'father_whatsapp', 'mother_whatsapp', 'guardian_whatsapp',
            'emergency_contact_phone',
        ] as $field) {
            if (! $request->exists($field) || $request->input($field) === null) {
                continue;
            }
            $digits = preg_replace('/\D+/', '', (string) $request->input($field));
            $request->merge([$field => $digits === '' ? null : $digits]);
        }
    }
}
