<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceReasonCode;
use App\Models\CommunicationLog;
use App\Models\CommunicationTemplate;
use App\Models\Student;
use App\Services\AttendanceAnalyticsService;
use App\Services\SMSService;
use App\Services\StudentAttendanceCalendarService;
use App\Services\StudentSearchService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiAttendanceController extends Controller
{
    public function __construct(
        protected SMSService $smsService,
        protected StudentAttendanceCalendarService $attendanceCalendar
    ) {
    }

    /**
     * Existing attendance for a class/stream on a date (for mobile to show live data).
     */
    public function classAttendance(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'class_id' => 'required|exists:classrooms,id',
            'stream_id' => 'nullable|exists:streams,id',
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $classId = (int) $request->class_id;
        $streamId = $request->stream_id ? (int) $request->stream_id : null;
        $user = $request->user();

        if ($user && $user->hasTeacherLikeRole()) {
            if (! $user->canMarkClassAttendanceForClassroom($classId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only class teachers can mark attendance for this class.',
                ], 403);
            }
        }

        $studentQuery = Student::where('classroom_id', $classId)
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->activeForCurrentTerm();
        if ($streamId !== null) {
            $studentQuery->where('stream_id', $streamId);
        }
        if ($user && $user->hasTeacherLikeRole()) {
            $user->applyTeacherStudentFilter($studentQuery);
        }
        $studentIds = $studentQuery->pluck('id');

        $records = Attendance::whereDate('date', $date)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->map(fn ($a) => [
                'student_id' => $a->student_id,
                'status' => $a->status === 'absent' && $a->is_excused ? 'absent' : $a->status,
                'reason' => $a->reason,
                'reason_code_id' => $a->reason_code_id,
                'excuse_notes' => $a->excuse_notes,
            ])
            ->values();

        return response()->json(['success' => true, 'data' => $records]);
    }

    /**
     * Whether attendance may be recorded on a date (school calendar).
     */
    public function schoolDay(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
        ]);

        $date = Carbon::parse($request->date)->toDateString();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'is_school_day' => $this->attendanceCalendar->isValidSchoolDay($date),
                'is_future' => Carbon::parse($date)->isFuture(),
            ],
        ]);
    }

    /**
     * Preset absence/late reasons used on web and mobile.
     */
    public function reasonCodes()
    {
        $codes = AttendanceReasonCode::active()
            ->get(['id', 'code', 'name', 'requires_excuse', 'is_medical']);

        return response()->json(['success' => true, 'data' => $codes]);
    }

    /**
     * School-day attendance report: present / absent / late / unmarked for a date.
     */
    public function report(Request $request, AttendanceAnalyticsService $analytics)
    {
        $request->validate([
            'date' => 'required|date',
            'status' => 'nullable|in:all,present,absent,late,unmarked',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'stream_id' => 'nullable|exists:streams,id',
            'search' => 'nullable|string|max:120',
            'per_page' => 'nullable|integer|min:10|max:100',
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $statusFilter = $request->input('status', 'all') ?: 'all';
        $perPage = (int) $request->input('per_page', 30);
        $user = $request->user();

        $studentQuery = Student::query()
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->activeForCurrentTerm();

        if ($request->filled('classroom_id')) {
            $studentQuery->where('classroom_id', (int) $request->classroom_id);
        }
        if ($request->filled('stream_id')) {
            $studentQuery->where('stream_id', (int) $request->stream_id);
        }
        if ($request->filled('search')) {
            app(StudentSearchService::class)->applySearch($studentQuery, (string) $request->search);
        }
        if ($user && $user->hasTeacherLikeRole()) {
            $user->applyTeacherStudentFilter($studentQuery);
        }

        $allIds = (clone $studentQuery)->pluck('id');
        $total = $allIds->count();

        $marks = $allIds->isEmpty()
            ? collect()
            : Attendance::query()
                ->whereDate('date', $date)
                ->whereIn('student_id', $allIds)
                ->orderByDesc('id')
                ->get(['id', 'student_id', 'status', 'reason', 'reason_code_id', 'is_excused', 'excuse_notes'])
                ->unique('student_id')
                ->keyBy('student_id');

        $present = $marks->where('status', 'present')->count();
        $absent = $marks->where('status', 'absent')->count();
        $late = $marks->where('status', 'late')->count();
        $unmarked = max(0, $total - $marks->count());

        $filteredIds = $allIds;
        if ($statusFilter === 'present') {
            $filteredIds = $marks->where('status', 'present')->keys();
        } elseif ($statusFilter === 'absent') {
            $filteredIds = $marks->where('status', 'absent')->keys();
        } elseif ($statusFilter === 'late') {
            $filteredIds = $marks->where('status', 'late')->keys();
        } elseif ($statusFilter === 'unmarked') {
            $filteredIds = $allIds->diff($marks->keys())->values();
        }

        $pageQuery = Student::query()
            ->with(['classroom', 'stream'])
            ->whereIn('id', $filteredIds)
            ->orderBy('first_name');

        $paginated = $pageQuery->paginate($perPage);
        $pageStudents = $paginated->getCollection();
        $consecutive = $analytics->consecutiveCountsForStudents($pageStudents, $date);

        $rows = $pageStudents->map(function (Student $s) use ($marks, $consecutive) {
            $mark = $marks->get($s->id);
            $status = $mark->status ?? 'unmarked';

            return [
                'student_id' => $s->id,
                'full_name' => trim(($s->first_name ?? '').' '.($s->middle_name ?? '').' '.($s->last_name ?? '')),
                'admission_number' => $s->admission_number ?? '',
                'classroom_id' => $s->classroom_id,
                'classroom_name' => $s->classroom->name ?? null,
                'stream_id' => $s->stream_id,
                'stream_name' => $s->stream->name ?? null,
                'status' => $status,
                'reason' => $mark->reason ?? null,
                'reason_code_id' => $mark->reason_code_id ?? null,
                'is_excused' => (bool) ($mark->is_excused ?? false),
                'excuse_notes' => $mark->excuse_notes ?? null,
                'consecutive_absences' => (int) ($consecutive[$s->id] ?? 0),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'is_school_day' => $this->attendanceCalendar->isValidSchoolDay($date),
                'is_future' => Carbon::parse($date)->isFuture(),
                'summary' => [
                    'total' => $total,
                    'present' => $present,
                    'absent' => $absent,
                    'late' => $late,
                    'unmarked' => $unmarked,
                ],
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
            ],
        ]);
    }

    /**
     * Students with consecutive absences at or above a threshold.
     */
    public function consecutive(Request $request, AttendanceAnalyticsService $analytics)
    {
        $request->validate([
            'date' => 'nullable|date',
            'threshold' => 'nullable|integer|min:1|max:30',
            'classroom_id' => 'nullable|exists:classrooms,id',
            'stream_id' => 'nullable|exists:streams,id',
            'search' => 'nullable|string|max:120',
            'per_page' => 'nullable|integer|min:10|max:100',
        ]);

        $date = $request->filled('date')
            ? Carbon::parse($request->date)->toDateString()
            : Carbon::today()->toDateString();
        $threshold = (int) $request->input('threshold', 3);
        $perPage = (int) $request->input('per_page', 30);
        $user = $request->user();

        $studentQuery = Student::query()
            ->with(['classroom', 'stream'])
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->activeForCurrentTerm();

        if ($request->filled('classroom_id')) {
            $studentQuery->where('classroom_id', (int) $request->classroom_id);
        }
        if ($request->filled('stream_id')) {
            $studentQuery->where('stream_id', (int) $request->stream_id);
        }
        if ($request->filled('search')) {
            app(StudentSearchService::class)->applySearch($studentQuery, (string) $request->search);
        }
        if ($user && $user->hasTeacherLikeRole()) {
            $user->applyTeacherStudentFilter($studentQuery);
        }

        $students = $studentQuery->orderBy('first_name')->get();
        $counts = $analytics->consecutiveCountsForStudents($students, $date);

        $matched = $students
            ->filter(fn (Student $s) => ($counts[$s->id] ?? 0) >= $threshold)
            ->sortByDesc(fn (Student $s) => $counts[$s->id] ?? 0)
            ->values();

        $total = $matched->count();
        $page = max(1, (int) $request->input('page', 1));
        $slice = $matched->slice(($page - 1) * $perPage, $perPage)->values();

        $todayMarks = $slice->isEmpty()
            ? collect()
            : Attendance::query()
                ->whereDate('date', $date)
                ->whereIn('student_id', $slice->pluck('id'))
                ->orderByDesc('id')
                ->get(['student_id', 'status'])
                ->unique('student_id')
                ->keyBy('student_id');

        $rows = $slice->map(function (Student $s) use ($counts, $todayMarks) {
            $mark = $todayMarks->get($s->id);

            return [
                'student_id' => $s->id,
                'full_name' => trim(($s->first_name ?? '').' '.($s->middle_name ?? '').' '.($s->last_name ?? '')),
                'admission_number' => $s->admission_number ?? '',
                'classroom_id' => $s->classroom_id,
                'classroom_name' => $s->classroom->name ?? null,
                'stream_id' => $s->stream_id,
                'stream_name' => $s->stream->name ?? null,
                'status' => $mark->status ?? 'unmarked',
                'consecutive_absences' => (int) ($counts[$s->id] ?? 0),
            ];
        })->values();

        $lastPage = max(1, (int) ceil($total / $perPage));

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'threshold' => $threshold,
                'data' => $rows,
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total === 0 ? null : (($page - 1) * $perPage) + 1,
                'to' => $total === 0 ? null : min($page * $perPage, $total),
            ],
        ]);
    }

    /**
     * Mark attendance for arbitrary students (report screen).
     * Request: { date, records: [{ student_id, status, ... }] }
     */
    public function markStudents(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'records' => 'required|array|min:1|max:200',
            'records.*.student_id' => 'required|integer|exists:students,id',
            'records.*.status' => 'required|in:present,absent,late,unmarked',
            'records.*.reason_code_id' => 'nullable|integer|exists:attendance_reason_codes,id',
            'records.*.reason' => 'nullable|string|max:500',
            'records.*.excuse_notes' => 'nullable|string|max:1000',
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $user = $request->user();
        $isToday = Carbon::parse($date)->isToday();

        if ($user && $user->isAcademicAdministratorUser()) {
            return response()->json(['success' => false, 'message' => 'Academic administrators cannot mark attendance.'], 403);
        }

        if (Carbon::parse($date)->isFuture()) {
            return response()->json(['success' => false, 'message' => 'Cannot mark attendance for a future date.'], 422);
        }

        $hasNonUnmark = collect($request->input('records', []))->contains(
            fn ($rec) => ($rec['status'] ?? '') !== 'unmarked'
        );
        if ($hasNonUnmark && ! $this->attendanceCalendar->isValidSchoolDay($date)) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance cannot be recorded on this date (weekend, holiday, or other non-school day).',
            ], 422);
        }

        $ids = collect($request->input('records', []))->pluck('student_id')->map(fn ($id) => (int) $id)->unique()->values();
        $query = Student::whereIn('id', $ids)
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->with('parent');
        if ($user && $user->hasTeacherLikeRole()) {
            if ($user->shouldRestrictToHomeroomDuties()) {
                $user->applyHomeroomStudentFilter($query);
            } else {
                $user->applyTeacherStudentFilter($query);
            }
        }
        $students = $query->get()->keyBy('id');
        if ($students->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No matching students were found.'], 422);
        }

        $count = 0;
        DB::transaction(function () use ($request, $date, $user, $isToday, $students, &$count) {
            foreach ($request->records as $rec) {
                $student = $students->get((int) $rec['student_id']);
                if (! $student) {
                    continue;
                }

                $status = $rec['status'];
                if ($status !== 'unmarked' && ! $this->attendanceCalendar->canMarkAttendanceForDate($student, $date)) {
                    continue;
                }

                if ($status === 'unmarked') {
                    Attendance::where('student_id', $student->id)->whereDate('date', $date)->forceDelete();
                    $count++;
                    continue;
                }

                $attendance = Attendance::firstOrNew([
                    'student_id' => $student->id,
                    'date' => $date,
                ]);
                $oldStatus = $attendance->exists ? $attendance->status : null;
                $attendance->status = $status;
                $this->applyReasonToAttendance($attendance, $status, is_array($rec) ? $rec : []);
                $attendance->marked_by = $user->id;
                $attendance->marked_at = now();
                $attendance->save();
                $count++;

                $this->notifyAttendanceChange($student, $oldStatus, $status, $attendance->reason, $isToday);
            }
        });

        return response()->json([
            'success' => true,
            'data' => [
                'message' => $count === 1
                    ? 'Attendance updated for 1 student.'
                    : "Attendance updated for {$count} students.",
                'count' => $count,
            ],
        ]);
    }

    /**
     * Mark attendance for a class/stream.
     * Request: { date, class_id, stream_id?, records: [{ student_id, status }, ...] }
     * status: present|absent|late|unmarked (unmarked = delete record)
     */
    public function mark(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'class_id' => 'required|exists:classrooms,id',
            'stream_id' => 'nullable|exists:streams,id',
            'records' => 'required|array|min:1',
            'records.*.student_id' => 'required|integer|exists:students,id',
            'records.*.status' => 'required|in:present,absent,late,unmarked',
            'records.*.reason_code_id' => 'nullable|integer|exists:attendance_reason_codes,id',
            'records.*.reason' => 'nullable|string|max:500',
            'records.*.excuse_notes' => 'nullable|string|max:1000',
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $classId = (int) $request->class_id;
        $streamId = $request->stream_id ? (int) $request->stream_id : null;
        $user = $request->user();
        $isToday = Carbon::parse($date)->isToday();

        if ($user && $user->isAcademicAdministratorUser()) {
            return response()->json(['success' => false, 'message' => 'Academic administrators cannot mark attendance.'], 403);
        }

        if (Carbon::parse($date)->isFuture()) {
            return response()->json(['success' => false, 'message' => 'Cannot mark attendance for a future date.'], 422);
        }

        $hasNonUnmark = false;
        foreach ($request->input('records', []) as $rec) {
            if (($rec['status'] ?? '') !== 'unmarked') {
                $hasNonUnmark = true;
                break;
            }
        }
        if ($hasNonUnmark && ! $this->attendanceCalendar->isValidSchoolDay($date)) {
            return response()->json([
                'success' => false,
                'message' => 'Attendance cannot be recorded on this date (weekend, holiday, or other non-school day).',
            ], 422);
        }

        if ($user->hasTeacherLikeRole() && ! $user->canMarkClassAttendanceForClassroom($classId)) {
            return response()->json([
                'success' => false,
                'message' => 'Only class teachers can mark attendance for this class.',
            ], 403);
        }

        $count = 0;

        DB::transaction(function () use ($request, $date, $classId, $streamId, $user, $isToday, &$count) {
            foreach ($request->records as $rec) {
                $studentId = (int) $rec['student_id'];
                $status = $rec['status'];

                $studentQ = Student::where('id', $studentId)
                    ->where('classroom_id', $classId)
                    ->when($streamId !== null, fn ($q) => $q->where('stream_id', $streamId))
                    ->where('archive', 0)
                    ->where('is_alumni', false);
                if ($user && $user->hasTeacherLikeRole()) {
                    $user->applyTeacherStudentFilter($studentQ);
                }
                $student = $studentQ->with('parent')->first();

                if (!$student) {
                    continue;
                }

                if ($status !== 'unmarked' && ! $this->attendanceCalendar->canMarkAttendanceForDate($student, $date)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'One or more students cannot be marked for this date (not enrolled yet or archived on this date).',
                    ], 422);
                }

                if ($status === 'unmarked') {
                    Attendance::where('student_id', $studentId)->whereDate('date', $date)->forceDelete();
                    continue;
                }

                $attendance = Attendance::firstOrNew([
                    'student_id' => $studentId,
                    'date' => $date,
                ]);
                $oldStatus = $attendance->exists ? $attendance->status : null;

                $attendance->status = $status;
                $this->applyReasonToAttendance($attendance, $status, is_array($rec) ? $rec : []);
                $attendance->marked_by = $user->id;
                $attendance->marked_at = now();
                $attendance->save();

                $count++;

                $this->notifyAttendanceChange($student, $oldStatus, $status, $attendance->reason, $isToday);
            }
        });

        return response()->json([
            'success' => true,
            'data' => [
                'message' => "Attendance updated for {$count} students.",
                'count' => $count,
            ],
        ]);
    }

    /**
     * Mark selected students absent without going class by class.
     * Start date defaults to the chosen day. End date is optional: blank means that day only.
     * Each record carries its own reason.
     */
    public function markAbsent(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:date',
            'student_ids' => 'required_without:records|array|min:1|max:200',
            'student_ids.*' => 'integer|exists:students,id',
            'records' => 'required_without:student_ids|array|min:1|max:200',
            'records.*.student_id' => 'required|integer|exists:students,id',
            'records.*.reason_code_id' => 'nullable|integer|exists:attendance_reason_codes,id',
            'records.*.reason' => 'nullable|string|max:500',
            'records.*.excuse_notes' => 'nullable|string|max:1000',
            'reason_code_id' => 'nullable|integer|exists:attendance_reason_codes,id',
            'reason' => 'nullable|string|max:500',
            'excuse_notes' => 'nullable|string|max:1000',
        ]);

        $start = Carbon::parse($request->date)->startOfDay();
        $end = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->startOfDay()
            : $start->copy();
        $user = $request->user();

        if ($user && $user->isAcademicAdministratorUser()) {
            return response()->json(['success' => false, 'message' => 'Academic administrators cannot mark attendance.'], 403);
        }

        if ($end->diffInDays($start) > 60) {
            return response()->json(['success' => false, 'message' => 'Absence range cannot be longer than 60 days.'], 422);
        }

        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $dateStr = $day->toDateString();
            if ($this->attendanceCalendar->isValidSchoolDay($dateStr)) {
                $dates[] = $dateStr;
            }
        }
        if ($dates === []) {
            return response()->json([
                'success' => false,
                'message' => 'No school days in that range. Weekends, holidays, and closed days are skipped.',
            ], 422);
        }

        $sharedReason = [
            'reason_code_id' => $request->input('reason_code_id'),
            'reason' => $request->input('reason'),
            'excuse_notes' => $request->input('excuse_notes'),
        ];
        $records = collect($request->input('records', []))
            ->map(function ($row) use ($sharedReason) {
                $row = is_array($row) ? $row : [];

                return [
                    'student_id' => (int) ($row['student_id'] ?? 0),
                    'reason_code_id' => $row['reason_code_id'] ?? $sharedReason['reason_code_id'],
                    'reason' => $row['reason'] ?? $sharedReason['reason'],
                    'excuse_notes' => $row['excuse_notes'] ?? $sharedReason['excuse_notes'],
                ];
            })
            ->filter(fn ($row) => $row['student_id'] > 0)
            ->keyBy('student_id');

        if ($records->isEmpty()) {
            foreach ((array) $request->input('student_ids', []) as $id) {
                $records->put((int) $id, [
                    'student_id' => (int) $id,
                    'reason_code_id' => $sharedReason['reason_code_id'],
                    'reason' => $sharedReason['reason'],
                    'excuse_notes' => $sharedReason['excuse_notes'],
                ]);
            }
        }

        $query = Student::whereIn('id', $records->keys()->all())
            ->where('archive', 0)
            ->where('is_alumni', false)
            ->with('parent');
        if ($user && $user->hasTeacherLikeRole()) {
            if ($user->shouldRestrictToHomeroomDuties()) {
                $user->applyHomeroomStudentFilter($query);
            } else {
                $user->applyTeacherStudentFilter($query);
            }
        }
        $students = $query->get();
        if ($students->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No matching students were found.'], 422);
        }

        $count = 0;
        $notified = [];
        DB::transaction(function () use ($students, $dates, $records, $user, &$count, &$notified) {
            foreach ($dates as $date) {
                foreach ($students as $student) {
                    if (! $this->attendanceCalendar->canMarkAttendanceForDate($student, $date)) {
                        continue;
                    }

                    $attendance = Attendance::firstOrNew([
                        'student_id' => $student->id,
                        'date' => $date,
                    ]);
                    $oldStatus = $attendance->exists ? $attendance->status : null;
                    $attendance->status = 'absent';
                    $this->applyReasonToAttendance($attendance, 'absent', $records->get($student->id, []));
                    $attendance->marked_by = $user->id;
                    $attendance->marked_at = now();
                    $attendance->save();
                    $count++;

                    if ($date === Carbon::today()->toDateString() && ! isset($notified[$student->id])) {
                        $this->notifyAttendanceChange($student, $oldStatus, 'absent', $attendance->reason, true);
                        $notified[$student->id] = true;
                    }
                }
            }
        });

        $dayCount = count($dates);
        $studentCount = $students->count();
        $message = $studentCount === 1
            ? '1 student marked absent'
            : "{$studentCount} students marked absent";
        $message .= $dayCount === 1 ? ' for 1 school day.' : " for {$dayCount} school days.";

        return response()->json([
            'success' => true,
            'data' => [
                'message' => $message,
                'count' => $count,
                'school_days' => $dayCount,
            ],
        ]);
    }

    protected function notifyAttendanceChange(Student $student, ?string $oldStatus, string $newStatus, ?string $reason, bool $isToday): void
    {
        if (! $isToday || $oldStatus === $newStatus || ! $student->parent) {
            return;
        }

        if ($newStatus === 'absent') {
            $this->notifyParentAbsent($student, $reason);
            try {
                app(\App\Services\ParentAppNotifyService::class)->notifyChildAbsent($student);
            } catch (\Throwable $e) {
                report($e);
            }

            return;
        }

        if ($oldStatus === 'absent' && in_array($newStatus, ['present', 'late'], true)) {
            $this->notifyParentAbsent($student, $reason, $newStatus, 'attendance_status_email');
        }
    }

    /**
     * @param  array<string, mixed>  $rec
     */
    protected function applyReasonToAttendance(Attendance $attendance, string $status, array $rec): void
    {
        if ($status === 'present' || $status === 'unmarked') {
            $attendance->reason = null;
            $attendance->reason_code_id = null;
            $attendance->is_excused = false;
            $attendance->is_medical_leave = false;
            $attendance->excuse_notes = null;

            return;
        }

        $reasonCodeId = isset($rec['reason_code_id']) && $rec['reason_code_id'] !== '' && $rec['reason_code_id'] !== null
            ? (int) $rec['reason_code_id']
            : null;
        $freeReason = trim((string) ($rec['reason'] ?? ''));
        $notes = trim((string) ($rec['excuse_notes'] ?? $freeReason));

        $presetReason = null;
        $isMedical = false;
        $isExcused = false;
        if ($reasonCodeId) {
            $code = AttendanceReasonCode::find($reasonCodeId);
            if ($code) {
                $presetReason = $code->name;
                $isMedical = (bool) $code->is_medical;
                $isExcused = (bool) $code->requires_excuse;
            } else {
                $reasonCodeId = null;
            }
        }

        $attendance->reason = $presetReason ?: ($freeReason !== '' ? $freeReason : null);
        $attendance->reason_code_id = $reasonCodeId;
        $attendance->is_excused = $isExcused;
        $attendance->is_medical_leave = $isMedical;
        $attendance->excuse_notes = $notes !== '' ? $notes : null;
    }

    protected function notifyParentAbsent(Student $student, ?string $reason = null, string $statusLabel = 'absent', string $templateCode = 'attendance_absent_sms'): void
    {
        try {
            if (! $student->parent) {
                return;
            }

            $tpl = CommunicationTemplate::where('code', $templateCode)->first();
            if (! $tpl && $templateCode !== 'attendance_absent_sms') {
                $tpl = CommunicationTemplate::where('code', 'attendance_absent_sms')->first();
            }
            if (!$tpl) {
                $tpl = CommunicationTemplate::firstOrCreate(
                    ['code' => 'attendance_absent_sms'],
                    [
                        'title' => 'Attendance: Absent (SMS)',
                        'type' => 'sms',
                        'content' => "Dear {{parent_name}},\n\n{{student_name}} was marked absent today. If clarification is needed, kindly contact the school.\n\nRegards,\n{{school_name}}",
                    ]
                );
            }

            CommunicationTemplate::firstOrCreate(
                ['code' => 'attendance_absent_whatsapp'],
                [
                    'title' => 'Attendance: Absent (WhatsApp)',
                    'type' => 'whatsapp',
                    'content' => $tpl->content,
                ]
            );

            $schoolName = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'school_name')->value('value') ?? config('app.name', 'School');
            $messageTemplate = str_replace(
                ['{{student_name}}', '{{attendance_status}}', '{{attendance_date}}', '{{attendance_reason}}', '{{school_name}}'],
                [$student->full_name, $statusLabel, 'today', $reason ?: '', $schoolName],
                $tpl->content ?? ''
            );
            if (filled($reason) && ! str_contains((string) ($tpl->content ?? ''), '{{attendance_reason}}')) {
                $messageTemplate = rtrim($messageTemplate)."\nReason: ".$reason;
            }

            $parentNotify = app(\App\Services\ParentSchoolNotificationService::class);
            $deferred = app(\App\Services\SmsDeferredMessageService::class);

            try {
                $parentNotify->sendWhatsAppTemplateToStudentParents(
                    $student,
                    $messageTemplate,
                    $tpl->title ?? $templateCode
                );
            } catch (\Throwable $e) {
                report($e);
            }

            foreach ($parentNotify->smsRecipients($student->parent) as $r) {
                $phone = $r['phone'] ?? null;
                if (! $phone) {
                    continue;
                }
                $message = personalize_message_for_parent_recipient($messageTemplate, $student, $r);
                if ($message === null) {
                    continue;
                }

                $required = \App\Services\SmsSegmentCalculator::segmentsForMessage($message);
                $canSend = ! \App\Services\CommunicationPauseService::isPaused()
                    && $this->smsService->hasSufficientCredits($required);

                if (! $canSend) {
                    $expiresAt = $deferred->attendanceExpiryToday();
                    if (now()->lessThan($expiresAt)) {
                        $deferred->defer(
                            \App\Services\SmsDeferredMessageService::KIND_ATTENDANCE_ABSENT,
                            $phone,
                            $message,
                            null,
                            'attendance_absent_sms',
                            'attendance',
                            'parent',
                            $student->parent->id ?? null,
                            $expiresAt,
                            ['student_id' => $student->id]
                        );
                        \App\Services\CommunicationPauseService::pauseDueToInsufficientCredits(
                            (float) ($this->smsService->checkBalance() ?? $this->smsService->getLastKnownBalance() ?? 0),
                            'ApiAttendanceController::notifyParentAbsent'
                        );
                    }
                    continue;
                }

                $response = $this->smsService->sendSMS($phone, $message);
                if (is_array($response) && ($response['error_code'] ?? '') === 'INSUFFICIENT_CREDITS') {
                    $expiresAt = $deferred->attendanceExpiryToday();
                    if (now()->lessThan($expiresAt)) {
                        $deferred->defer(
                            \App\Services\SmsDeferredMessageService::KIND_ATTENDANCE_ABSENT,
                            $phone,
                            $message,
                            null,
                            'attendance_absent_sms',
                            'attendance',
                            'parent',
                            $student->parent->id ?? null,
                            $expiresAt,
                            ['student_id' => $student->id]
                        );
                    }
                    \App\Services\CommunicationPauseService::pauseDueToInsufficientCredits(
                        (float) ($response['balance'] ?? 0),
                        'ApiAttendanceController::notifyParentAbsent'
                    );
                    continue;
                }

                CommunicationLog::create([
                    'recipient_type' => 'parent',
                    'recipient_id' => $student->parent->id ?? null,
                    'contact' => $phone,
                    'channel' => 'sms',
                    'message' => $message,
                    'status' => 'sent',
                    'title' => $tpl->title ?? $templateCode,
                    'target' => 'attendance',
                    'type' => 'sms',
                    'sent_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
