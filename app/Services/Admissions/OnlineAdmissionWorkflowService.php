<?php

namespace App\Services\Admissions;

use App\Models\Academics\Classroom;
use App\Models\CommunicationTemplate;
use App\Models\DropOffPoint;
use App\Models\OnlineAdmission;
use App\Models\ParentInfo;
use App\Models\Setting;
use App\Models\Student;
use App\Services\FamilyLinkingService;
use App\Services\PhoneNumberService;
use App\Services\SMSService;
use App\Services\TransportFeeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Shared online admission workflow (enroll, reject, waitlist, status updates).
 * Used by API mobile workspace; mirrors web OnlineAdmissionController actions.
 */
class OnlineAdmissionWorkflowService
{
    public function updateStatus(OnlineAdmission $admission, array $data, int $userId): OnlineAdmission
    {
        if ($admission->enrolled) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been enrolled.',
            ]);
        }

        $status = $data['application_status'];
        $pipeline = match ($status) {
            'contacted' => 'contacted',
            'under_review' => 'review',
            'interviewed' => 'interview',
            'ready_to_enroll' => 'admission_form',
            'waitlisted' => 'waitlist',
            'enrolled' => 'enrolled',
            'rejected' => 'rejected',
            default => $admission->pipeline_stage,
        };

        if (! empty($data['classroom_id']) || ! empty($data['preferred_classroom_id'])) {
            $classroomId = $data['classroom_id'] ?? $data['preferred_classroom_id'] ?? $admission->preferred_classroom_id;
            $classroom = $classroomId ? Classroom::withoutGlobalScope('offered')->find($classroomId) : null;
            if ($classroom && empty($admission->interview_required)) {
                $data['interview_required'] = app(AdmissionInterviewPolicy::class)->forClassroom($classroom);
            }
        }

        $admission->update([
            'application_status' => $status,
            'pipeline_stage' => $pipeline,
            'review_notes' => $data['review_notes'] ?? $admission->review_notes,
            'reviewed_by' => $userId,
            'review_date' => now(),
            'classroom_id' => $data['classroom_id'] ?? $admission->classroom_id,
            'stream_id' => $data['stream_id'] ?? $admission->stream_id,
            'interview_required' => $data['interview_required'] ?? $admission->interview_required,
            // Leaving waitlist clears position so UI/filters stay accurate.
            'waitlist_position' => $status === 'waitlisted'
                ? $admission->waitlist_position
                : null,
        ]);

        if ($data['application_status'] === 'waitlisted' && ! $admission->waitlist_position) {
            $maxPosition = OnlineAdmission::where('application_status', 'waitlisted')
                ->max('waitlist_position') ?? 0;
            $admission->update(['waitlist_position' => $maxPosition + 1]);
        }

        return $admission->fresh();
    }

    public function addToWaitlist(OnlineAdmission $admission, ?string $reviewNotes, int $userId): OnlineAdmission
    {
        if ($admission->enrolled) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been enrolled.',
            ]);
        }

        // Idempotent: already waitlisted keeps current position.
        if ($admission->application_status === 'waitlisted' && $admission->waitlist_position) {
            $admission->update([
                'reviewed_by' => $userId,
                'review_date' => now(),
                'review_notes' => $reviewNotes ?? $admission->review_notes ?? 'Added to waiting list',
            ]);

            return $admission->fresh();
        }

        $maxPosition = OnlineAdmission::where('application_status', 'waitlisted')
            ->max('waitlist_position') ?? 0;

        $admission->update([
            'application_status' => 'waitlisted',
            'waitlist_position' => $maxPosition + 1,
            'reviewed_by' => $userId,
            'review_date' => now(),
            'review_notes' => $reviewNotes ?? 'Added to waiting list',
        ]);

        return $admission->fresh();
    }

    public function reject(OnlineAdmission $admission, int $userId): OnlineAdmission
    {
        if ($admission->enrolled) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been enrolled.',
            ]);
        }

        $admission->update([
            'application_status' => 'rejected',
            'reviewed_by' => $userId,
            'review_date' => now(),
            // Keep the row; clear waitlist position when leaving waitlist
            'waitlist_position' => null,
        ]);

        return $admission->fresh();
    }

    public function enroll(OnlineAdmission $admission, array $validated, int $userId): Student
    {
        if ($admission->enrolled) {
            throw ValidationException::withMessages([
                'application' => 'This application has already been processed.',
            ]);
        }

        $admissionDate = ! empty($validated['admission_date'])
            ? \Carbon\Carbon::parse($validated['admission_date'])->toDateString()
            : now()->toDateString();

        app(AdmissionInterviewService::class)->assertCanEnroll($admission);

        $detector = app(\App\Services\Students\StudentDuplicateDetector::class);
        $detector->assertNoStudentDuplicates(
            $detector->candidateFromOnlineAdmission($admission),
            ! empty($validated['confirm_duplicate'])
        );

        return DB::transaction(function () use ($admission, $validated, $admissionDate, $userId) {
            $classroom = Classroom::withCount(['streams', 'primaryStreams'])->find($validated['classroom_id']);
            $classroomHasStreams = $classroom && (($classroom->streams_count ?? 0) + ($classroom->primary_streams_count ?? 0)) > 0;
            if ($classroomHasStreams && empty($validated['stream_id'])) {
                throw ValidationException::withMessages([
                    'stream_id' => 'Please select a stream for the chosen classroom.',
                ]);
            }

            $phoneSvc = app(PhoneNumberService::class);
            foreach ([
                ['value' => $admission->father_phone, 'cc' => $admission->father_phone_country_code ?? '+254', 'label' => 'Father phone'],
                ['value' => $admission->mother_phone, 'cc' => $admission->mother_phone_country_code ?? '+254', 'label' => 'Mother phone'],
                ['value' => $admission->guardian_phone, 'cc' => $admission->guardian_phone_country_code ?? '+254', 'label' => 'Guardian phone'],
            ] as $rule) {
                if (empty($rule['value'])) {
                    continue;
                }
                $res = $phoneSvc->validateLocalDigitsLength($rule['value'], $rule['cc']);
                if (! $res['ok']) {
                    throw ValidationException::withMessages([
                        'phone' => $rule['label'].' must be '.$res['min'].'-'.$res['max'].' digits for '.$res['code'].'.',
                    ]);
                }
            }

            $phoneFormatter = app(PhoneNumberService::class);
            $formatPhone = fn (?string $number, ?string $code = '+254') => $phoneFormatter->formatWithCountryCode($number, $code);

            $parentData = [
                'father_name' => $admission->father_name,
                'father_first_name' => $admission->father_first_name,
                'father_middle_name' => $admission->father_middle_name,
                'father_last_name' => $admission->father_last_name,
                'father_id_type' => $admission->father_id_type,
                'father_country_of_residence' => $admission->father_country_of_residence,
                'father_phone' => $formatPhone($admission->father_phone, $admission->father_phone_country_code ?? '+254'),
                'father_phone_country_code' => $admission->father_phone_country_code ?? '+254',
                'father_whatsapp' => $formatPhone($admission->father_whatsapp, $admission->father_phone_country_code ?? '+254'),
                'father_email' => $admission->father_email,
                'father_id_number' => $admission->father_id_number,
                'father_id_document' => $admission->father_id_document,
                'mother_name' => $admission->mother_name,
                'mother_first_name' => $admission->mother_first_name,
                'mother_middle_name' => $admission->mother_middle_name,
                'mother_last_name' => $admission->mother_last_name,
                'mother_id_type' => $admission->mother_id_type,
                'mother_country_of_residence' => $admission->mother_country_of_residence,
                'mother_phone' => $formatPhone($admission->mother_phone, $admission->mother_phone_country_code ?? '+254'),
                'mother_phone_country_code' => $admission->mother_phone_country_code ?? '+254',
                'mother_whatsapp' => $formatPhone($admission->mother_whatsapp, $admission->mother_phone_country_code ?? '+254'),
                'mother_email' => $admission->mother_email,
                'mother_id_number' => $admission->mother_id_number,
                'mother_id_document' => $admission->mother_id_document,
                'guardian_name' => $admission->guardian_name,
                'guardian_first_name' => $admission->guardian_first_name,
                'guardian_middle_name' => $admission->guardian_middle_name,
                'guardian_last_name' => $admission->guardian_last_name,
                'guardian_id_type' => $admission->guardian_id_type,
                'guardian_country_of_residence' => $admission->guardian_country_of_residence,
                'guardian_phone' => $formatPhone($admission->guardian_phone, $admission->guardian_phone_country_code ?? '+254'),
                'guardian_phone_country_code' => $admission->guardian_phone_country_code ?? '+254',
                'guardian_whatsapp' => $formatPhone($admission->guardian_whatsapp, $admission->guardian_phone_country_code ?? '+254'),
                'guardian_relationship' => $admission->guardian_relationship,
                'marital_status' => $admission->marital_status,
            ];

            if (empty($parentData['father_id_document']) && empty($parentData['mother_id_document']) && $admission->parent_id_card) {
                $parentData['father_id_document'] = $admission->parent_id_card;
            }

            $linker = app(FamilyLinkingService::class);
            $matched = $linker->findMatchingParent($parentData);
            $parent = $matched ?: ParentInfo::create($parentData);

            $admissionNumber = $this->generateNextAdmissionNumber();

            $dropOffPointLabel = null;
            if (! empty($validated['drop_off_point_other'])) {
                $dropOffPointLabel = $validated['drop_off_point_other'];
            } elseif (! empty($validated['drop_off_point_id'])) {
                $dropOffPointLabel = optional(DropOffPoint::find($validated['drop_off_point_id']))->name;
            }

            $photoPath = null;
            if ($admission->passport_photo && storage_public()->exists($admission->passport_photo)) {
                $newPath = 'students/photos/'.basename($admission->passport_photo);
                if (storage_public()->copy($admission->passport_photo, $newPath)) {
                    $photoPath = $newPath;
                } else {
                    $photoPath = $admission->passport_photo;
                }
            }

            $birthCertPath = null;
            if ($admission->birth_certificate) {
                try {
                    $disk = function_exists('storage_private') ? storage_private() : \Illuminate\Support\Facades\Storage::disk('local');
                    if ($disk->exists($admission->birth_certificate)) {
                        $newPath = 'students/documents/birth_'.basename($admission->birth_certificate);
                        $disk->copy($admission->birth_certificate, $newPath);
                        $birthCertPath = $newPath;
                    } elseif (storage_public()->exists($admission->birth_certificate)) {
                        $birthCertPath = $admission->birth_certificate;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Failed to copy birth certificate on enroll: '.$e->getMessage());
                    $birthCertPath = $admission->birth_certificate;
                }
            }

            $enrollmentYear = $validated['enrollment_year']
                ?? $admission->enrollment_year
                ?? (get_current_academic_year() ?? (int) date('Y'));
            $enrollmentTerm = $validated['enrollment_term']
                ?? $admission->enrollment_term
                ?? (get_current_term_number() ?? 1);

            $student = Student::create(array_merge([
                'admission_number' => $admissionNumber,
                'first_name' => $admission->first_name,
                'middle_name' => $admission->middle_name,
                'last_name' => $admission->last_name,
                'dob' => $admission->dob,
                'gender' => $admission->gender,
                'classroom_id' => $validated['classroom_id'],
                'stream_id' => $validated['stream_id'] ?? null,
                'category_id' => $validated['category_id'],
                'trip_id' => $validated['trip_id'] ?? null,
                'drop_off_point_id' => $validated['drop_off_point_id'] ?? null,
                'drop_off_point_other' => $validated['drop_off_point_other'] ?? null,
                'drop_off_point' => $dropOffPointLabel,
                'parent_id' => $parent->id,
                'nemis_number' => $admission->nemis_number,
                'knec_assessment_number' => $admission->knec_assessment_number,
                'marital_status' => $admission->marital_status,
                'photo_path' => $photoPath,
                'birth_certificate_path' => $birthCertPath,
                'has_allergies' => isset($validated['has_allergies']) ? (bool) $validated['has_allergies'] : (bool) $admission->has_allergies,
                'allergies_notes' => $validated['allergies_notes'] ?? $admission->allergies_notes,
                'is_fully_immunized' => isset($validated['is_fully_immunized']) ? (bool) $validated['is_fully_immunized'] : (bool) $admission->is_fully_immunized,
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? $admission->emergency_contact_name,
                'emergency_contact_phone' => $formatPhone(
                    $validated['emergency_contact_phone'] ?? $admission->emergency_contact_phone,
                    '+254'
                ),
                'preferred_hospital' => $validated['preferred_hospital'] ?? $admission->preferred_hospital,
                'residential_area' => $validated['residential_area'] ?? $admission->residential_area,
                'status' => 'active',
                'admission_date' => $admissionDate,
                'enrollment_year' => $enrollmentYear,
                'enrollment_term' => $enrollmentTerm,
            ], array_filter([
                'nationality' => $admission->nationality,
                'county_of_birth' => $admission->county_of_birth,
                'sub_county_of_birth' => $admission->sub_county_of_birth,
                'location_of_birth' => $admission->location_of_birth,
                'birth_certificate_entry_no' => $admission->birth_certificate_entry_no,
                'medical_condition' => $admission->medical_condition,
                'religion' => $admission->religion,
                'learner_interests' => $admission->learner_interests,
                'orphan_status' => $admission->orphan_status,
                'has_special_needs' => $admission->has_special_needs,
                'disability_type' => $admission->disability_type,
            ], static fn ($value) => $value !== null && $value !== '')));

            $linker->ensureFamilyForStudentFromParent($student, $parent);

            if (! empty($validated['drop_off_point_id']) || ! empty($validated['transport_fee_amount'])) {
                TransportFeeService::billFromEnrollmentDropOff(
                    $student,
                    isset($validated['transport_fee_amount']) && $validated['transport_fee_amount'] !== ''
                        ? (float) $validated['transport_fee_amount']
                        : null,
                    'online_admission',
                    'Captured during online admission approval',
                    true
                );
            }

            $admission->update([
                'enrolled' => true,
                'application_status' => 'enrolled',
                'pipeline_stage' => 'enrolled',
                'student_id' => $student->id,
                'reviewed_by' => $userId,
                'review_date' => now(),
                'classroom_id' => $validated['classroom_id'],
                'stream_id' => $validated['stream_id'] ?? null,
                'waitlist_position' => null,
            ]);

            if ($admission->admission_application_id) {
                \App\Models\Admissions\AdmissionApplication::where('id', $admission->admission_application_id)
                    ->update([
                        'status' => \App\Models\Admissions\AdmissionApplication::STATUS_ENROLLED,
                        'student_id' => $student->id,
                        'reviewed_at' => now(),
                    ]);
            }

            try {
                $this->sendAdmissionCommunication($student->load(['classroom', 'stream']), $parent);
            } catch (\Exception $e) {
                Log::warning('Failed to send admission welcome messages: '.$e->getMessage(), [
                    'student_id' => $student->id,
                    'admission_id' => $admission->id,
                ]);
            }

            try {
                $feeYear = $enrollmentYear ?? (get_current_academic_year() ?? (int) date('Y'));
                $feeTerm = $enrollmentTerm ?? (get_current_term_number() ?? 1);
                \App\Services\FeePostingService::chargeFeesForNewStudent($student, $feeYear, $feeTerm);
                app(InterviewFeeService::class)->creditInterviewFeeOnEnroll($admission->fresh(), $student, $feeYear, $feeTerm);
            } catch (\Exception $e) {
                Log::warning('Failed to charge fees for new student from online admission: '.$e->getMessage(), [
                    'student_id' => $student->id,
                    'admission_id' => $admission->id,
                ]);
            }

            return $student->fresh(['classroom', 'stream']);
        });
    }

    protected function generateNextAdmissionNumber(): string
    {
        $prefix = (string) Setting::get('student_id_prefix', 'RKS');
        $start = Setting::getInt('student_id_start', 1);
        $prefixLen = strlen($prefix);
        $maxNumeric = (int) Student::query()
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
            if (! Student::query()->where('admission_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.(string) time();
    }

    protected function sendAdmissionCommunication(Student $student, ParentInfo $parent): void
    {
        $smsTemplate = CommunicationTemplate::where('code', 'admissions_welcome_sms')->first();
        $emailTemplate = CommunicationTemplate::where('code', 'admissions_welcome_email')->first();
        $whatsappTemplate = CommunicationTemplate::where('code', 'admissions_welcome_whatsapp')->first();

        $schoolName = DB::table('settings')->where('key', 'school_name')->value('value') ?? config('app.name', 'School');
        $schoolPhone = DB::table('settings')->where('key', 'school_phone')->value('value') ?? '';
        $schoolEmail = DB::table('settings')->where('key', 'school_email')->value('value') ?? '';

        $parentName = $parent->primary_contact_name ?? $parent->father_name ?? $parent->mother_name ?? $parent->guardian_name ?? 'Parent';
        $variables = [
            'parent_name' => $parentName,
            'student_name' => $student->full_name ?? trim($student->first_name.' '.$student->last_name),
            'admission_number' => $student->admission_number ?? '',
            'class_name' => $student->classroom?->name ?? '',
            'stream_name' => $student->stream?->name ?? '',
            'school_name' => $schoolName,
            'school_phone' => $schoolPhone,
            'school_email' => $schoolEmail,
            'profile_update_link' => url('/parent/profile'),
        ];

        $replacePlaceholders = function ($text, $vars) {
            foreach ($vars as $key => $value) {
                $text = str_replace('{{'.$key.'}}', (string) $value, $text);
            }

            return $text;
        };

        app(SMSService::class);
        $parentNotify = app(\App\Services\ParentSchoolNotificationService::class);
        unset($variables['parent_name']);

        if ($smsTemplate) {
            $smsBody = $replacePlaceholders($smsTemplate->content, $variables);
            $parentNotify->sendSmsTemplateToStudentParents($student, $smsBody, $smsTemplate->title ?? 'Admission');
        }
        if ($emailTemplate) {
            $subjectTpl = $replacePlaceholders($emailTemplate->subject ?? $emailTemplate->title, $variables);
            $bodyTpl = $replacePlaceholders($emailTemplate->content, $variables);
            $parentNotify->sendEmailTemplateToStudentParents($student, $subjectTpl, $bodyTpl);
        }
        if ($whatsappTemplate) {
            $waBody = $replacePlaceholders($whatsappTemplate->content, $variables);
            $parentNotify->sendWhatsAppTemplateToStudentParents($student, $waBody, $whatsappTemplate->title ?? 'Admission');
        }
    }
}
