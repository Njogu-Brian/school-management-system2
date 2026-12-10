<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Laragear\WebAuthn\Http\Routes as WebAuthnRoutes;

/*
|--------------------------------------------------------------------------
| Controller Imports
|--------------------------------------------------------------------------
*/
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AppDownloadController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\DashboardController;

// Attendance
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Attendance\AttendanceNotificationController;
use App\Http\Controllers\Attendance\AttendanceReasonCodeController;

// Transport
use App\Http\Controllers\TransportController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\DropOffPointController;
use App\Http\Controllers\StudentAssignmentController;
use App\Http\Controllers\StudentDropOffController;

// Staff / HR
use App\Http\Controllers\Hr\StaffController;
use App\Http\Controllers\Hr\StaffRegistrationController;
use App\Http\Controllers\Hr\PublicStaffRegistrationController;
use App\Http\Controllers\Hr\StaffProfileController;
use App\Http\Controllers\Hr\RolePermissionController;
use App\Http\Controllers\Hr\LookupController; // HR lookup CRUD (categories, departments, job titles, custom fields)
use App\Http\Controllers\Admin\SeniorTeacherAssignmentController;
use App\Http\Controllers\Academics\AcademicConfigController;
use App\Http\Controllers\Settings\SchoolDayController;
use App\Http\Controllers\Settings\SettingController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\Reports\PhoneNormalizationReportController;

// Students & Parents
use App\Http\Controllers\Students\StudentController;
use App\Http\Controllers\Students\FamilyUpdateController;
use App\Http\Controllers\Students\ParentInfoController;
use App\Http\Controllers\Students\OnlineAdmissionController;
use App\Http\Controllers\Students\FamilyController;
use App\Http\Controllers\Students\FamilyIntegrityReportController;
use App\Http\Controllers\Students\MedicalRecordController;
use App\Http\Controllers\Students\DisciplinaryRecordController;
use App\Http\Controllers\Students\ExtracurricularActivityController;
use App\Http\Controllers\Students\AcademicHistoryController;
use App\Http\Controllers\Students\StudentCategoryController;
use App\Http\Controllers\Students\ParentCredentialsController;
use App\Http\Controllers\FileDownloadController;
use App\Http\Controllers\MediaController;

// Communication
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\CommunicationTemplateController;
use App\Http\Controllers\CommunicationAnnouncementController;
use App\Http\Controllers\PlaceholderController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Controllers\WasenderSessionController;
use App\Http\Controllers\CommunicationDocumentController;
use App\Http\Controllers\CommunicationNoteController;
use App\Http\Controllers\ParentNotificationBlockController;

// Finance
use App\Http\Controllers\Finance\VoteheadController;
use App\Http\Controllers\Finance\FeeStructureController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Finance\InvoicePublishController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\BankAccountController;
use App\Http\Controllers\Finance\PaymentMethodController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\Finance\CreditNoteController;
use App\Http\Controllers\Finance\DebitNoteController;
use App\Http\Controllers\Finance\InvoiceAdjustmentController;
use App\Http\Controllers\Finance\OptionalFeeController;
use App\Http\Controllers\Finance\PostingController;
use App\Http\Controllers\Finance\JournalController;
use App\Http\Controllers\Finance\FeeStatementController;
use App\Http\Controllers\Finance\StudentStatementController;
use App\Http\Controllers\Finance\ReceiptController;
use App\Http\Controllers\Finance\FeeReminderController;
use App\Http\Controllers\Finance\ScheduledFeeCommunicationController;
use App\Http\Controllers\Finance\FeePaymentPlanController;
use App\Http\Controllers\Finance\FeeConcessionController;
use App\Http\Controllers\Finance\DiscountController;
use App\Http\Controllers\Finance\DocumentSettingsController;
use App\Http\Controllers\Finance\LegacyFinanceImportController;
use App\Http\Controllers\Finance\TransportFeeController;
use App\Http\Controllers\Finance\BankStatementController;
use App\Http\Controllers\Finance\PaymentThresholdController;

// Swimming
use App\Http\Controllers\Swimming\SwimmingAttendanceController;
use App\Http\Controllers\Swimming\SwimmingWalletController;
use App\Http\Controllers\Swimming\SwimmingReportController;
use App\Http\Controllers\Swimming\SwimmingSettingsController;
use App\Http\Controllers\Activities\ActivityFeeController;

// Academics
use App\Http\Controllers\Academics\ClassroomController;
use App\Http\Controllers\Academics\StreamController;
use App\Http\Controllers\Academics\AssignTeachersController;
use App\Http\Controllers\Academics\SubjectController;
use App\Http\Controllers\Academics\ExamController;
use App\Http\Controllers\Academics\ExamGradeController;
use App\Http\Controllers\Academics\ExamMarkController;
use App\Http\Controllers\Academics\ReportCardController;
use App\Http\Controllers\Academics\ReportCardSkillController;
use App\Http\Controllers\Academics\BehaviourController;
use App\Http\Controllers\Academics\HomeworkController;
use App\Http\Controllers\Academics\HomeworkDiaryController;
use App\Http\Controllers\Academics\StudentDiaryController;
use App\Http\Controllers\Academics\StudentBehaviourController;
use App\Http\Controllers\Academics\ExamScheduleController;
use App\Http\Controllers\Academics\ExamTypeController;
use App\Http\Controllers\Academics\ExamResultController;
use App\Http\Controllers\Academics\ExamClassroomGradingController;
use App\Http\Controllers\Academics\ExamPublishingController;
use App\Http\Controllers\Academics\StudentSkillGradeController;
use App\Http\Controllers\Academics\SchemeOfWorkController;
use App\Http\Controllers\Academics\LessonPlanController;
use App\Http\Controllers\Academics\CBCStrandController;
use App\Http\Controllers\Academics\CBCSubstrandController;
use App\Http\Controllers\Academics\LearningAreaController;
use App\Http\Controllers\Academics\CompetencyController;
use App\Http\Controllers\Academics\PortfolioAssessmentController;
use App\Http\Controllers\Academics\TimetableController;
use App\Http\Controllers\Academics\ExtraCurricularActivityController as AcademicsExtraCurricularActivityController;
use App\Http\Controllers\Academics\CurriculumDesignController;
use App\Http\Controllers\Academics\CurriculumAssistantController;
use App\Http\Controllers\Academics\ExamAnalyticsController;
use App\Http\Controllers\Academics\ExamReportsController;
use App\Http\Controllers\ParentPortal\DiaryController as ParentDiaryController;

// Communication

// Events & Documents
use App\Http\Controllers\EventCalendarController;
use App\Http\Controllers\DocumentManagementController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\GeneratedDocumentController;
use App\Http\Controllers\BackupRestoreController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => redirect()->route('login'));

Route::get('/app/play-store', [AppDownloadController::class, 'playStore'])->name('app.play-store');
Route::get('/app/android.apk', [AppDownloadController::class, 'apk'])->name('app.apk');

// Public legal pages (no auth — required for Play Store / App Store listings)
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms', 'legal.terms')->name('terms');

// Passkeys (WebAuthn)
// CSRF is disabled for these routes in bootstrap/app.php (validateCsrfTokens except list)
// because the browser's WebAuthn client posts JSON directly without a CSRF token.
WebAuthnRoutes::register();

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::post('/demo/login-as/{persona}', [\App\Http\Controllers\Auth\DemoQuickLoginController::class, 'loginAs'])
        ->where('persona', 'super_admin|director|teacher|accountant|senior_teacher|academic_admin')
        ->middleware('throttle:30,1')
        ->name('demo.login-as');

    Route::get('/auth/google/redirect', [SocialAuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    
    // Password Reset
    Route::get('/password/reset', [AuthController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/password/email', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/password/reset/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/password/reset', [AuthController::class, 'reset'])->name('password.update');
    
    // OTP Password Reset
    Route::get('/password/reset-otp', [AuthController::class, 'showOTPResetForm'])->name('password.reset.otp');
    Route::post('/password/reset-otp', [AuthController::class, 'resetWithOTP'])->name('password.reset.otp.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Public student search (kept public per your original)
Route::get('/students/search', [StudentController::class, 'search'])->name('students.search');

// Public finance views (no authentication required, using hashed IDs/tokens)
// These routes explicitly use hashed_id/public_token, not numeric IDs
Route::get('receipt/{token}', [\App\Http\Controllers\Finance\PaymentController::class, 'publicViewReceipt'])
    ->where('token', '[A-Za-z0-9]{10}') // Only 10-char tokens, not numeric IDs
    ->name('receipts.public');
Route::get('receipt/{token}/pay-now', [\App\Http\Controllers\Finance\PaymentController::class, 'createPayNowFromReceiptToken'])
    ->where('token', '[A-Za-z0-9]{10}')
    ->name('receipts.pay-now');
Route::get('my-receipts/{token}', [\App\Http\Controllers\Finance\PaymentController::class, 'myReceipts'])
    ->where('token', '[A-Za-z0-9]{32}')
    ->name('receipts.my-receipts');
Route::get('invoice/{hash}', [\App\Http\Controllers\Finance\InvoiceController::class, 'publicView'])
    ->where('hash', '[A-Za-z0-9]{10}') // Only 10-char hashes, not numeric IDs
    ->name('invoices.public');
Route::get('invoice/{hash}/pdf', [\App\Http\Controllers\Finance\InvoiceController::class, 'publicPdf'])
    ->where('hash', '[A-Za-z0-9]{10}')
    ->name('invoices.public.pdf');
Route::get('statement/{hash}', [\App\Http\Controllers\Finance\StudentStatementController::class, 'publicView'])
    ->where('hash', '[A-Za-z0-9]{10}') // Only 10-char hashes, not numeric IDs
    ->name('statements.public');
Route::get('payment-plan/{hash}', [\App\Http\Controllers\Finance\FeePaymentPlanController::class, 'publicView'])
    ->where('hash', '[A-Za-z0-9]{10}') // Only 10-char hashes, not numeric IDs
    ->name('payment-plans.public');

// SMS Delivery Report Webhook
Route::post('/webhooks/sms/dlr', [CommunicationController::class, 'smsDeliveryReport'])->name('webhooks.sms.dlr');
Route::match(['GET', 'POST'], '/webhooks/whatsapp/meta', [WhatsAppWebhookController::class, 'handleMeta'])->name('webhooks.whatsapp.meta');
Route::post('/webhooks/whatsapp/wasender', [WhatsAppWebhookController::class, 'handle'])->name('webhooks.whatsapp.wasender');

// Payment Webhooks (public, no auth required)
// Support both GET (for validation/testing) and POST (for actual callbacks)
Route::match(['GET', 'POST'], '/webhooks/payment/mpesa', [\App\Http\Controllers\PaymentWebhookController::class, 'handleMpesa'])->name('payment.webhook.mpesa');
Route::post('/webhooks/payment/mpesa/c2b', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'handleC2BCallback'])->name('payment.webhook.mpesa.c2b');
// Alternative C2B route without "mpesa" in path (required by Safaricom - they don't allow "mpesa" in URLs)
Route::post('/webhooks/payment/c2b', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'handleC2BCallback'])->name('payment.webhook.c2b');
Route::post('/webhooks/payment/stripe', [\App\Http\Controllers\PaymentWebhookController::class, 'handleStripe'])->name('payment.webhook.stripe');
Route::post('/webhooks/payment/paypal', [\App\Http\Controllers\PaymentWebhookController::class, 'handlePaypal'])->name('payment.webhook.paypal');

// Public Payment Pages (no auth required)
Route::get('/pay', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'showPublicSelfPayForm'])->name('payment.public.form');
Route::post('/pay/lookup', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'lookupPublicSelfPayStudent'])->middleware('throttle:30,1')->name('payment.public.lookup');
Route::post('/pay', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'processPublicSelfPay'])->middleware('throttle:10,1')->name('payment.public.process');
Route::get('/pay/{identifier}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'showPaymentPage'])->name('payment.link.show');
Route::post('/pay/{identifier}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'processLinkPayment'])->name('payment.link.process');
Route::get('/pay/waiting/{transaction}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'showPublicWaiting'])->name('payment.link.waiting');
Route::get('/pay/transaction/{transaction}/status', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'getTransactionStatus'])->name('payment.link.transaction.status');
Route::post('/pay/transaction/{transaction}/cancel', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'cancelTransaction'])->name('payment.link.transaction.cancel');
Route::get('/invoice/{invoice:hashed_id}/pay', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'showInvoicePayment'])->name('invoice.pay');
Route::post('/invoice/{invoice}/pay/mpesa', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'processInvoicePayment'])->name('invoice.pay.mpesa');

// Public family profile update (no auth)
Route::get('/family-update/{token}', [FamilyUpdateController::class, 'publicForm'])->name('family-update.form')
    ->where('token', '[A-Za-z0-9]{32}');
Route::post('/family-update/{token}', [FamilyUpdateController::class, 'submit'])->name('family-update.submit')
    ->where('token', '[A-Za-z0-9]{32}');
// Public (token-based) preview/download of legacy private uploads linked to the family/student
Route::get('/family-update/{token}/files/{model}/{id}/{field}', [FamilyUpdateController::class, 'publicFilePreview'])
    ->where('token', '[A-Za-z0-9]{32}')
    ->name('family-update.files.preview');
Route::get('/family-update/{token}/files/{model}/{id}/{field}/download', [FamilyUpdateController::class, 'publicFileDownload'])
    ->where('token', '[A-Za-z0-9]{32}')
    ->name('family-update.files.download');

// Public family report card portal (no auth)
Route::get('/family/reports/{token}', [\App\Http\Controllers\FamilyReportPortalController::class, 'portal'])->name('family.reports.portal');
Route::get('/family/reports/{token}/report/{publicToken}', [\App\Http\Controllers\FamilyReportPortalController::class, 'show'])->name('family.reports.show');
Route::get('/family/reports/{token}/report/{publicToken}/pdf', [\App\Http\Controllers\FamilyReportPortalController::class, 'pdf'])->name('family.reports.pdf');
Route::get('/r/{token}', [\App\Http\Controllers\FamilyReportPortalController::class, 'legacyPublic'])->name('report_cards.public');

// Short, app-domain URL for signed storage redirects (S3 signed URLs are extremely long).
Route::get('/media/{disk}/{encodedPath}', [MediaController::class, 'signedRedirect'])
    ->name('media.signed')
    ->where('disk', '[A-Za-z0-9_]+')
    ->where('encodedPath', '[A-Za-z0-9\\-_]+');

// Admin file download for private files
Route::middleware(['auth', 'role:Super Admin|Admin|Secretary'])->group(function () {
    Route::get('/admin/files/{model}/{id}/{field}', [FileDownloadController::class, 'show'])
        ->name('file.download');
});

/*
|--------------------------------------------------------------------------
| Self-service Profile (Auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/my/profile',  [StaffProfileController::class, 'show'])->name('staff.profile.show');
    Route::post('/my/profile', [StaffProfileController::class, 'update'])->name('staff.profile.update');
    Route::get('/my/bank-branches', [StaffProfileController::class, 'bankBranches'])->name('staff.my-bank-branches');
    // Friendly alias
    Route::redirect('/profile', '/my/profile')->name('staff.profile.alias');

    Route::get('/password/change', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'update'])->name('password.change.update');
});

/*
|--------------------------------------------------------------------------
| Home redirect by role (Auth)
|--------------------------------------------------------------------------
*/
Route::get('/home', function () {
    $user = Auth::user();

    // Prefer Spatie helpers; also be tolerant of case/aliases
    $aliases = [
        'super admin'            => 'admin.dashboard',
        'director'               => 'admin.dashboard',
        'admin'                  => 'admin.dashboard',
        'secretary'              => 'admin.dashboard',
        'academic administrator' => 'admin.dashboard',
        'accountant'             => 'finance.dashboard',
        'finance officer'        => 'finance.dashboard',
        'senior teacher'         => 'senior_teacher.dashboard',
        'deputy senior teacher'  => 'senior_teacher.dashboard',
        'teacher'                => 'teacher.dashboard',
        'supervisor'             => 'supervisor.dashboard',
        'driver'                 => 'transport.dashboard',
        'parent'                 => 'parent.dashboard',
        'student'                => 'student.dashboard',
    ];

    // If the user has any role that maps above, send them there.
    foreach ($aliases as $role => $route) {
        if ($user->hasRole($role) || $user->hasRole(ucwords($role))) {
            return redirect()->route($route);
        }
    }

    // Fallback: if user has roles, send supervisors/teachers to appropriate dashboard
    if (is_supervisor() && !$user->hasAnyRole(['Admin', 'Super Admin'])) {
        return redirect()->route('supervisor.dashboard');
    }
    if ($user->hasAnyRole(['Teacher','teacher'])) {
        return redirect()->route('teacher.dashboard');
    }

    abort(403, 'No dashboard defined for your role.');
})->middleware('auth')->name('home');

/*
|--------------------------------------------------------------------------
| Dashboards (Auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
    Route::get('/search/suggest', [\App\Http\Controllers\SearchController::class, 'suggest'])->name('search.suggest');
    Route::get('/admin/home', [DashboardController::class, 'adminDashboard'])
        ->middleware('role:Super Admin|Director|Admin|Secretary|Academic Administrator')
        ->name('admin.dashboard');
    Route::get('/teacher/home',  [DashboardController::class, 'teacherDashboard'])
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Supervisor')
        ->name('teacher.dashboard');
    Route::get('/supervisor/home',  [DashboardController::class, 'supervisorDashboard'])->name('supervisor.dashboard');
    Route::get('/parent/home',   [DashboardController::class, 'parentDashboard'])->name('parent.dashboard');
    Route::get('/student/home',  [DashboardController::class, 'studentDashboard'])->name('student.dashboard');
    Route::get('/finance/home',  [DashboardController::class, 'financeDashboard'])
        ->middleware('role:Super Admin|Director|Admin|Secretary|Accountant|Finance Officer')
        ->name('finance.dashboard');
    Route::get('/transport/home',[DashboardController::class, 'transportDashboard'])
        ->middleware('role:Super Admin|Director|Admin|Secretary|Driver')
        ->name('transport.dashboard');
});

/*
|--------------------------------------------------------------------------
| Authenticated Modules
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    // Permanent PDF export downloads (token never expires; owner-only).
    Route::get('/pdf-exports/{token}/download', \App\Http\Controllers\PdfExportDownloadController::class)
        ->where('token', '[A-Za-z0-9]{32,96}')
        ->name('pdf-exports.download');

     /*
    |----------------------------------------------------------------------
    | Attendance  (teachers can access)
    |----------------------------------------------------------------------
    */
    Route::prefix('attendance')
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Deputy Senior Teacher|Academic Administrator|Supervisor')
        ->group(function () {
            Route::get('/mark',          [AttendanceController::class, 'markForm'])->name('attendance.mark.form');
            Route::post('/mark',         [AttendanceController::class, 'mark'])->name('attendance.mark');
            Route::get('/records',       [AttendanceController::class, 'records'])->name('attendance.records');
            Route::get('/at-risk',       [AttendanceController::class, 'atRiskStudents'])->name('attendance.at-risk');
            Route::get('/consecutive',   [AttendanceController::class, 'consecutiveAbsences'])->name('attendance.consecutive');
            Route::get('/students/{student}/analytics', [AttendanceController::class, 'studentAnalytics'])->name('attendance.student-analytics');
            Route::post('/update-consecutive', [AttendanceController::class, 'updateConsecutiveCounts'])->name('attendance.update-consecutive');
            Route::post('/notify-consecutive', [AttendanceController::class, 'notifyConsecutiveAbsences'])->name('attendance.notify-consecutive');
            Route::get('/edit/{id}',     [AttendanceController::class, 'edit'])->name('attendance.edit');
            Route::post('/update/{id}',  [AttendanceController::class, 'update'])->name('attendance.update');
            Route::delete('/unmark/{id}', [AttendanceController::class, 'unmark'])->name('attendance.unmark');
        });

    // Attendance notifications
    Route::prefix('attendance/notifications')
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')
        ->group(function () {
            Route::get('/',            [AttendanceNotificationController::class, 'index'])->name('attendance.notifications.index');
            Route::get('/create',      [AttendanceNotificationController::class, 'create'])->name('attendance.notifications.create');
            Route::post('/',           [AttendanceNotificationController::class, 'store'])->name('attendance.notifications.store');
            Route::get('/{id}/edit',   [AttendanceNotificationController::class, 'edit'])->name('attendance.notifications.edit');
            Route::put('/{id}',        [AttendanceNotificationController::class, 'update'])->name('attendance.notifications.update');
            Route::delete('/{id}',     [AttendanceNotificationController::class, 'destroy'])->name('attendance.notifications.destroy');

            Route::get('/notify',      [AttendanceNotificationController::class, 'notifyForm'])->name('attendance.notifications.notify.form');
            Route::post('/notify',     [AttendanceNotificationController::class, 'sendNotify'])->name('attendance.notifications.notify.send');
        });

    // Attendance reason codes
    Route::prefix('attendance/reason-codes')
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')
        ->group(function () {
            Route::get('/',            [AttendanceReasonCodeController::class, 'index'])->name('attendance.reason-codes.index');
            Route::get('/create',      [AttendanceReasonCodeController::class, 'create'])->name('attendance.reason-codes.create');
            Route::post('/',           [AttendanceReasonCodeController::class, 'store'])->name('attendance.reason-codes.store');
            Route::get('/{reasonCode}/edit', [AttendanceReasonCodeController::class, 'edit'])->name('attendance.reason-codes.edit');
            Route::put('/{reasonCode}', [AttendanceReasonCodeController::class, 'update'])->name('attendance.reason-codes.update');
            Route::delete('/{reasonCode}', [AttendanceReasonCodeController::class, 'destroy'])->name('attendance.reason-codes.destroy');
        });

    /*
    |----------------------------------------------------------------------
    | Swimming Management
    | Mark attendance: class teachers + senior teachers + admin.
    | Records, wallets, payments, reports: staff who are not plain class teachers only.
    |----------------------------------------------------------------------
    */
    Route::prefix('swimming')->group(function () {
        Route::middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Supervisor')->group(function () {
            Route::get('/attendance', [SwimmingAttendanceController::class, 'create'])->name('swimming.attendance.create');
            Route::post('/attendance', [SwimmingAttendanceController::class, 'store'])->name('swimming.attendance.store');
        });

        Route::middleware('role:Super Admin|Admin|Secretary|Senior Teacher')->group(function () {
            Route::get('/attendance/records', [SwimmingAttendanceController::class, 'index'])->name('swimming.attendance.index');
            Route::post('/attendance/{attendance}/retry-payment', [SwimmingAttendanceController::class, 'retryPayment'])->name('swimming.attendance.retry-payment');
            Route::post('/attendance/bulk-retry-payments', [SwimmingAttendanceController::class, 'bulkRetryPayments'])->name('swimming.attendance.bulk-retry-payments');
            Route::post('/attendance/send-payment-reminders', [SwimmingAttendanceController::class, 'sendPaymentReminders'])->name('swimming.attendance.send-payment-reminders');

            Route::get('/wallets', [SwimmingWalletController::class, 'index'])->name('swimming.wallets.index');
            Route::get('/wallets/student/{student}', [SwimmingWalletController::class, 'show'])->name('swimming.wallets.show');
            Route::post('/wallets/student/{student}/adjust', [SwimmingWalletController::class, 'adjust'])->name('swimming.wallets.adjust');
            Route::post('/wallets/student/{student}/fix-orphaned-credits', [SwimmingWalletController::class, 'fixOrphanedCredits'])->name('swimming.wallets.fix-orphaned-credits');
            Route::post('/wallets/credit-from-optional-fees', [SwimmingWalletController::class, 'creditFromOptionalFees'])->name('swimming.wallets.credit-from-optional-fees');
            Route::post('/wallets/process-unpaid-attendance', [SwimmingWalletController::class, 'processUnpaidAttendance'])->name('swimming.wallets.process-unpaid-attendance');
            Route::post('/wallets/unallocate-swimming-payments', [SwimmingWalletController::class, 'unallocateSwimmingPayments'])->name('swimming.wallets.unallocate-payments');

            Route::get('/payments/create', [\App\Http\Controllers\Swimming\SwimmingPaymentController::class, 'create'])->name('swimming.payments.create');
            Route::post('/payments', [\App\Http\Controllers\Swimming\SwimmingPaymentController::class, 'store'])->name('swimming.payments.store');
            Route::get('/payments/student/{student}/siblings', [\App\Http\Controllers\Swimming\SwimmingPaymentController::class, 'getSiblings'])->name('swimming.payments.siblings');

            Route::post('/payments/student/{student}/send-balance', [\App\Http\Controllers\Swimming\SwimmingPaymentController::class, 'sendBalanceCommunication'])->name('swimming.payments.send-balance');
            Route::post('/payments/bulk-send-balance', [\App\Http\Controllers\Swimming\SwimmingPaymentController::class, 'bulkSendBalanceCommunications'])->name('swimming.payments.bulk-send-balance');
            Route::get('/payments/bulk-send-progress', [\App\Http\Controllers\Swimming\SwimmingPaymentController::class, 'getBulkSendProgress'])->name('swimming.payments.bulk-send-progress');

            Route::get('/reports/unpaid-sessions', [SwimmingReportController::class, 'unpaidSessions'])->name('swimming.reports.unpaid-sessions');
            Route::get('/reports/wallet-balances', [SwimmingReportController::class, 'walletBalances'])->name('swimming.reports.wallet-balances');
            Route::get('/reports/revenue-vs-sessions', [SwimmingReportController::class, 'revenueVsSessions'])->name('swimming.reports.revenue-vs-sessions');
        });

        Route::prefix('settings')
            ->middleware('role:Super Admin|Admin')
            ->group(function () {
                Route::get('/', [SwimmingSettingsController::class, 'index'])->name('swimming.settings.index');
                Route::post('/', [SwimmingSettingsController::class, 'update'])->name('swimming.settings.update');
            });
    });

    /*
    |----------------------------------------------------------------------
    | Activity fees (optional voteheads): rosters from billed optional fees,
    | printable lists, simple attendance (not wallet-based like swimming).
    |----------------------------------------------------------------------
    */
    Route::prefix('activity-fees')->group(function () {
        Route::middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Supervisor|Director')->group(function () {
            Route::get('/parent-requests', [\App\Http\Controllers\Activities\ParentActivityRequestController::class, 'index'])->name('activity-fees.parent-requests.index');
            Route::post('/parent-requests/{parentRequest}/approve', [\App\Http\Controllers\Activities\ParentActivityRequestController::class, 'approve'])->name('activity-fees.parent-requests.approve');
            Route::post('/parent-requests/{parentRequest}/reject', [\App\Http\Controllers\Activities\ParentActivityRequestController::class, 'reject'])->name('activity-fees.parent-requests.reject');
        });

        Route::middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Supervisor')->group(function () {
            Route::get('/', [ActivityFeeController::class, 'index'])->name('activity-fees.index');
            Route::get('/{votehead}', [ActivityFeeController::class, 'show'])->name('activity-fees.show');
            Route::get('/{votehead}/print', [ActivityFeeController::class, 'printRoster'])->name('activity-fees.print');
            Route::get('/{votehead}/attendance', [ActivityFeeController::class, 'attendance'])->name('activity-fees.attendance');
            Route::post('/{votehead}/attendance', [ActivityFeeController::class, 'attendanceStore'])->name('activity-fees.attendance.store');
        });

        Route::middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Supervisor')->group(function () {
            Route::get('/{votehead}/records', [ActivityFeeController::class, 'records'])->name('activity-fees.records');
        });
    });

    /*
    |----------------------------------------------------------------------
    | Academics (teachers included)
    |----------------------------------------------------------------------
    */
    Route::prefix('academics')->as('academics.')
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Deputy Senior Teacher|Supervisor|Academic Administrator|Director')
        ->group(function () {

        // Core setup
        Route::post('classrooms/{classroom}/archive', [ClassroomController::class, 'archive'])->name('classrooms.archive');
        Route::post('classrooms/{classroom}/restore', [ClassroomController::class, 'restore'])->name('classrooms.restore');
        Route::resource('classrooms',      ClassroomController::class)->except(['show']);
        Route::resource('streams',         StreamController::class)->except(['show']);
        Route::post('streams/{id}/quick-update', [StreamController::class, 'quickUpdate'])->name('streams.quick-update');
        Route::post('streams/{id}/unassign-classroom', [StreamController::class, 'unassignFromClassroom'])->name('streams.unassign-classroom');
        Route::post('classrooms/{classroom}/assign-stream', [StreamController::class, 'assignToClassroom'])->name('classrooms.assign-stream');
        Route::post('classrooms/{classroom}/quick-homeroom', [StreamController::class, 'quickUpdateClassroom'])->name('classrooms.quick-homeroom');
        Route::post('streams/{id}/assign-teachers', [StreamController::class, 'assignTeachers'])->name('streams.assign-teachers');
        Route::get('subjects/teacher-assignments', [SubjectController::class, 'teacherAssignments'])->name('subjects.teacher-assignments');
        Route::post('subjects/teacher-assignments', [SubjectController::class, 'saveTeacherAssignments'])->name('subjects.teacher-assignments.save');
        Route::post('subjects/{id}/restore', [SubjectController::class, 'restore'])->name('subjects.restore');
        Route::delete('subjects/{id}/force', [SubjectController::class, 'forceDestroy'])->name('subjects.force-destroy');
        Route::resource('subjects',        SubjectController::class);
        Route::post('subjects/generate-cbc', [SubjectController::class, 'generateCBCSubjects'])->name('subjects.generate-cbc');
        Route::post('subjects/assign-classrooms', [SubjectController::class, 'assignToClassrooms'])->name('subjects.assign-classrooms');
        
        // Teacher Assignments (classroom + stream pivots)
        Route::get('assign-teachers', [AssignTeachersController::class, 'index'])->name('assign-teachers');
        Route::post('assign-teachers/clear', [AssignTeachersController::class, 'clearAllAssignments'])->name('assign-teachers.clear');
        Route::post('classrooms/{id}/assign-class-teacher', [AssignTeachersController::class, 'assignClassTeacher'])->name('classrooms.assign-class-teacher');
        Route::post('classrooms/{id}/assign-assistant-class-teacher', [AssignTeachersController::class, 'assignAssistantClassTeacher'])->name('classrooms.assign-assistant-class-teacher');

        // Unified teacher-centric assignments (streams + subjects + class/assistant teacher)
        Route::get('teacher-assignments', [\App\Http\Controllers\Academics\TeacherAssignmentController::class, 'index'])->name('teacher-assignments.index');
        Route::get('teacher-assignments/{staff}/edit', [\App\Http\Controllers\Academics\TeacherAssignmentController::class, 'edit'])->name('teacher-assignments.edit');
        Route::post('teacher-assignments/{staff}', [\App\Http\Controllers\Academics\TeacherAssignmentController::class, 'update'])->name('teacher-assignments.update');
        
        // Student Promotions
        Route::get('promotions', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'index'])->name('promotions.index');
        Route::get('promotions/alumni', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'alumni'])->name('promotions.alumni');
        Route::post('promotions/promote-school', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'promoteSchool'])->name('promotions.promote-school');
        Route::get('promotions/{classroom}', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'show'])->name('promotions.show');
        Route::post('promotions/{classroom}/promote', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'promote'])->name('promotions.promote');
        Route::post('promotions/{classroom}/promote-all', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'promoteAll'])->name('promotions.promote-all');
        Route::post('promotions/students/{student}/demote', [\App\Http\Controllers\Academics\StudentPromotionController::class, 'demote'])->name('promotions.demote');

        // Exams + lookups
        Route::get('exams/results',      [ExamResultController::class, 'index'])->name('exams.results.index');
        Route::prefix('exams/grading')->name('exams.grading.')->group(function () {
            Route::get('/', [ExamClassroomGradingController::class, 'index'])->name('index');
            Route::get('/bulk', [ExamClassroomGradingController::class, 'bulkForm'])->name('bulk');
            Route::post('/bulk', [ExamClassroomGradingController::class, 'bulkApply'])->name('bulk-apply');
            Route::get('/duplicate', [ExamClassroomGradingController::class, 'duplicateForm'])->name('duplicate');
            Route::post('/duplicate', [ExamClassroomGradingController::class, 'duplicateScheme'])->name('duplicate-store');
            Route::get('/{classroom}/edit', [ExamClassroomGradingController::class, 'edit'])->name('edit');
            Route::put('/{classroom}', [ExamClassroomGradingController::class, 'update'])->name('update');
        });
        Route::post('exams/publish/{exam}', [ExamPublishingController::class, 'publish'])->name('exams.publish');
        Route::post('exams/reopen/{exam}', [ExamController::class, 'reopen'])->name('exams.reopen');
        Route::get('exams/timetable', [ExamController::class, 'timetable'])->name('exams.timetable');
        Route::get('exams/bulk-create', [ExamController::class, 'createBulk'])->name('exams.bulk-create');
        Route::post('exams/bulk-store', [ExamController::class, 'storeBulk'])->name('exams.bulk-store');
        Route::post('exams/bulk-update', [ExamController::class, 'bulkUpdate'])->name('exams.bulk-update');
        Route::post('exams/bulk-delete', [ExamController::class, 'bulkDestroy'])->name('exams.bulk-destroy');
        Route::resource('exam-grades', ExamGradeController::class);
        Route::resource('exams', ExamController::class);

        // Exam schedules
        Route::get('exams/{exam}/schedules',                   [ExamScheduleController::class, 'index'])->name('exams.schedules.index');
        Route::post('exams/{exam}/schedules',                  [ExamScheduleController::class, 'store'])->name('exams.schedules.store');
        Route::patch('exams/{exam}/schedules/{examSchedule}',  [ExamScheduleController::class, 'update'])->name('exams.schedules.update');
        Route::delete('exams/{exam}/schedules/{examSchedule}', [ExamScheduleController::class, 'destroy'])->name('exams.schedules.destroy');

        // Exam marks routes are defined in routes/teacher.php with proper permissions
        Route::get('exam-marks/changes', [ExamMarkController::class, 'changes'])->name('exam-marks.changes');
        Route::post('exam-marks/changes/review', [ExamMarkController::class, 'reviewChanges'])->name('exam-marks.changes.review');

        // Schemes of Work
        Route::resource('schemes-of-work', SchemeOfWorkController::class)->parameters(['schemes-of-work' => 'schemes_of_work']);
        Route::post('schemes-of-work/{schemes_of_work}/approve', [SchemeOfWorkController::class, 'approve'])->name('schemes-of-work.approve');
        Route::post('schemes-of-work/generate', [SchemeOfWorkController::class, 'generate'])->name('schemes-of-work.generate');
        Route::get('schemes-of-work/{schemes_of_work}/export-pdf', [SchemeOfWorkController::class, 'exportPdf'])->name('schemes-of-work.export-pdf');
        Route::get('schemes-of-work/{schemes_of_work}/export-excel', [SchemeOfWorkController::class, 'exportExcel'])->name('schemes-of-work.export-excel');
        Route::post('schemes-of-work/bulk-export', [SchemeOfWorkController::class, 'bulkExport'])->name('schemes-of-work.bulk-export');

        // Lesson Plans
        Route::resource('lesson-plans', LessonPlanController::class)->parameters(['lesson-plans' => 'lesson_plan']);
        Route::get('lesson-plans-review-queue', [LessonPlanController::class, 'reviewQueue'])->name('lesson-plans.review-queue');
        Route::get('lesson-plans-analytics', [LessonPlanController::class, 'analytics'])->name('lesson-plans.analytics');
        Route::post('lesson-plans/{lesson_plan}/approve', [LessonPlanController::class, 'approve'])->name('lesson-plans.approve');
        Route::post('lesson-plans/{lesson_plan}/reject', [LessonPlanController::class, 'reject'])->name('lesson-plans.reject');
        Route::get('lesson-plans/{lesson_plan}/export-pdf', [LessonPlanController::class, 'exportPdf'])->name('lesson-plans.export-pdf');
        Route::get('lesson-plans/{lesson_plan}/export-excel', [LessonPlanController::class, 'exportExcel'])->name('lesson-plans.export-excel');
        Route::get('lesson-plans/{lesson_plan}/assign-homework', [LessonPlanController::class, 'assignHomeworkForm'])->name('lesson-plans.assign-homework');
        Route::post('lesson-plans/{lesson_plan}/assign-homework', [LessonPlanController::class, 'assignHomework'])->name('lesson-plans.assign-homework.store');

        // Curriculum Designs
        Route::resource('curriculum-designs', CurriculumDesignController::class)->parameters(['curriculum-designs' => 'curriculum_design']);
        Route::get('curriculum-designs/{curriculum_design}/review', [CurriculumDesignController::class, 'review'])->name('curriculum-designs.review');
        Route::post('curriculum-designs/{curriculum_design}/reprocess', [CurriculumDesignController::class, 'reprocess'])->name('curriculum-designs.reprocess');
        Route::get('curriculum-designs/{curriculum_design}/progress', [CurriculumDesignController::class, 'progress'])->name('curriculum-designs.progress');

        // Curriculum AI Assistant
        Route::prefix('curriculum-assistant')->name('curriculum-assistant.')->group(function () {
            Route::post('generate', [CurriculumAssistantController::class, 'generate'])->name('generate');
            Route::post('chat', [CurriculumAssistantController::class, 'chat'])->name('chat');
        });

        // Homework Diary
        Route::resource('homework-diary', HomeworkDiaryController::class)->parameters(['homework-diary' => 'homework_diary']);
        Route::get('homework-diary/{homework_diary}/submit', [HomeworkDiaryController::class, 'submitForm'])->name('homework-diary.submit');
        Route::post('homework-diary/{homework_diary}/submit', [HomeworkDiaryController::class, 'submit'])->name('homework-diary.submit.store');
        Route::get('homework-diary/{homework_diary}/mark', [HomeworkDiaryController::class, 'markForm'])->name('homework-diary.mark');
        Route::post('homework-diary/{homework_diary}/mark', [HomeworkDiaryController::class, 'mark'])->name('homework-diary.mark.store');
        Route::put('homework-diary/{homework_diary}/submission', [HomeworkDiaryController::class, 'updateSubmission'])->name('homework-diary.update-submission');

        // Learning Areas (Admin/Teacher can view, Admin only can manage)
        Route::resource('learning-areas', LearningAreaController::class)->parameters(['learning-areas' => 'learning_area']);
        Route::get('learning-areas/{learning_area}/strands', [LearningAreaController::class, 'getStrands'])->name('learning-areas.strands');

        // Competencies
        Route::resource('competencies', CompetencyController::class)->parameters(['competencies' => 'competency']);
        Route::get('competencies/by-substrand', [CompetencyController::class, 'getBySubstrand'])->name('competencies.by-substrand');
        Route::get('competencies/by-strand', [CompetencyController::class, 'getByStrand'])->name('competencies.by-strand');

        // CBC Strands (Admin only)
        Route::middleware('role:Super Admin|Admin')->group(function() {
            Route::resource('cbc-strands', CBCStrandController::class)->parameters(['cbc-strands' => 'cbc_strand']);
            Route::get('cbc-strands/{cbc_strand}/substrands', [CBCStrandController::class, 'substrands'])->name('cbc-strands.substrands');
            Route::resource('cbc-substrands', CBCSubstrandController::class)->parameters(['cbc-substrands' => 'cbc_substrand']);
        });

        // AJAX endpoints for dynamic filtering
        Route::get('schemes-of-work/get-strands', [SchemeOfWorkController::class, 'getStrands'])->name('schemes-of-work.get-strands');
        Route::get('lesson-plans/get-substrands', [LessonPlanController::class, 'getSubstrands'])->name('lesson-plans.get-substrands');

        // Portfolio Assessments
        Route::resource('portfolio-assessments', PortfolioAssessmentController::class)->parameters(['portfolio-assessments' => 'portfolio_assessment']);

        // Timetable
        Route::get('timetable', [TimetableController::class, 'index'])->name('timetable.index');
        Route::get('timetable/whole-school', [TimetableController::class, 'wholeSchool'])->name('timetable.whole-school');
        Route::post('timetable/whole-school/feasibility', [TimetableController::class, 'wholeSchoolFeasibility'])->name('timetable.whole-school.feasibility');
        Route::post('timetable/whole-school/generate', [TimetableController::class, 'wholeSchoolGenerate'])->name('timetable.whole-school.generate');
        Route::post('timetable/whole-school/publish', [TimetableController::class, 'wholeSchoolPublish'])->name('timetable.whole-school.publish');
        Route::get('timetable/whole-school/run/{run}', [TimetableController::class, 'wholeSchoolRunEditor'])->name('timetable.whole-school.run');
        Route::post('timetable/whole-school/run/{run}/slot', [TimetableController::class, 'wholeSchoolRunUpdateSlot'])->name('timetable.whole-school.run.slot');
        Route::post('timetable/whole-school/run/{run}/lock', [TimetableController::class, 'wholeSchoolRunToggleLock'])->name('timetable.whole-school.run.lock');
        Route::post('timetable/whole-school/run/{run}/regenerate-stream', [TimetableController::class, 'wholeSchoolRunRegenerateStream'])->name('timetable.whole-school.run.regenerate-stream');
        Route::get('timetable/whole-school/teacher-load', [TimetableController::class, 'wholeSchoolTeacherLoad'])->name('timetable.whole-school.teacher-load');
        Route::get('timetable/whole-school/substitutions', [TimetableController::class, 'wholeSchoolSubstitutions'])->name('timetable.whole-school.substitutions');
        Route::post('timetable/whole-school/substitutions', [TimetableController::class, 'wholeSchoolSubstitutionsStore'])->name('timetable.whole-school.substitutions.store');
        Route::get('timetable/whole-school/replicate', [TimetableController::class, 'wholeSchoolReplicate'])->name('timetable.whole-school.replicate');
        Route::post('timetable/whole-school/replicate', [TimetableController::class, 'wholeSchoolReplicateStore'])->name('timetable.whole-school.replicate.store');
        Route::get('timetable/classroom/{classroom}', [TimetableController::class, 'classroom'])->name('timetable.classroom');
        Route::get('timetable/classroom/{classroom}/edit', [TimetableController::class, 'edit'])->name('timetable.edit');
        Route::get('timetable/teacher/{teacher}', [TimetableController::class, 'teacher'])->name('timetable.teacher');
        Route::post('timetable/generate', [TimetableController::class, 'generate'])->name('timetable.generate');
        Route::post('timetable/save', [TimetableController::class, 'save'])->name('timetable.save');
        Route::post('timetable/duplicate', [TimetableController::class, 'duplicate'])->name('timetable.duplicate');
        Route::put('timetable/{timetable}/period', [TimetableController::class, 'updatePeriod'])->name('timetable.period.update');
        Route::post('timetable/check-conflicts', [TimetableController::class, 'checkConflicts'])->name('timetable.check-conflicts');

        // Extra-Curricular Activities / Activities
        Route::resource('extra-curricular-activities', AcademicsExtraCurricularActivityController::class)->parameters(['extra-curricular-activities' => 'extra_curricular_activity']);
        Route::post('extra-curricular-activities/{extra_curricular_activity}/assign-students', [AcademicsExtraCurricularActivityController::class, 'assignStudents'])->name('extra-curricular-activities.assign-students');
        
        // Alias route for "activities"
        Route::get('activities', [AcademicsExtraCurricularActivityController::class, 'index'])->name('activities.index');
        Route::get('activities/create', [AcademicsExtraCurricularActivityController::class, 'create'])->name('activities.create');
        Route::post('activities', [AcademicsExtraCurricularActivityController::class, 'store'])->name('activities.store');
        Route::get('activities/{extra_curricular_activity}', [AcademicsExtraCurricularActivityController::class, 'show'])->name('activities.show');
        Route::get('activities/{extra_curricular_activity}/edit', [AcademicsExtraCurricularActivityController::class, 'edit'])->name('activities.edit');
        Route::put('activities/{extra_curricular_activity}', [AcademicsExtraCurricularActivityController::class, 'update'])->name('activities.update');
        Route::delete('activities/{extra_curricular_activity}', [AcademicsExtraCurricularActivityController::class, 'destroy'])->name('activities.destroy');

        // Classroom Subject Lessons per Week
        Route::put('classroom-subjects/{classroomSubject}/update-lessons', [SubjectController::class, 'updateLessonsPerWeek'])->name('classroom-subjects.update-lessons');

        // Homework & Diaries
        Route::resource('homework', HomeworkController::class);
        Route::prefix('diaries')->name('diaries.')->group(function () {
            Route::get('/', [StudentDiaryController::class, 'index'])->name('index');
            Route::post('/purge-orphans', [StudentDiaryController::class, 'purgeOrphans'])->name('purge-orphans');
            Route::post('/entries/bulk', [StudentDiaryController::class, 'bulkStore'])->name('entries.bulk-store');
            Route::get('/{diary}', [StudentDiaryController::class, 'show'])->name('show');
            Route::post('/{diary}/entries', [StudentDiaryController::class, 'storeEntry'])->name('entries.store');
        });

        Route::middleware('role:Parent|parent')->prefix('parent/diaries')->name('parent.diaries.')->group(function () {
            Route::get('/', [ParentDiaryController::class, 'index'])->name('index');
            Route::get('/{student}', [ParentDiaryController::class, 'show'])->name('show');
            Route::post('/{student}/entries', [ParentDiaryController::class, 'storeEntry'])->name('entries.store');
        });

        // Term Assessment
        Route::get('assessments/term', [ReportCardController::class,'termAssessment'])->name('assessments.term');

        // Generate batch reports
        Route::get('report_cards/generate',  [ReportCardController::class,'generateForm'])->name('report_cards.generate.form');
        Route::post('report_cards/generate', [ReportCardController::class,'generate'])->name('report_cards.generate');
        Route::get('report_cards/bulk-print', [ReportCardController::class, 'bulkPrint'])
            ->middleware('long_pdf_export')
            ->name('report_cards.bulk_print');

        // Report Cards
        Route::resource('report_cards', ReportCardController::class)
            ->names('report_cards')
            ->parameters(['report_cards' => 'report_card']);

        Route::delete('report_cards/{report_card}', [ReportCardController::class,'destroy'])->name('report_cards.destroy');
        Route::post('report_cards/bulk-publish', [ReportCardController::class, 'bulkPublish'])->name('report_cards.bulk_publish');
        Route::post('report_cards/bulk-publish-class', [ReportCardController::class, 'bulkPublishClass'])->name('report_cards.bulk_publish_class');
        Route::post('report_cards/bulk-publish-from-filters-no-notify', [ReportCardController::class, 'bulkPublishFromFiltersNoNotify'])->name('report_cards.bulk_publish_from_filters_no_notify');
        Route::post('report_cards/{report_card}/publish', [ReportCardController::class,'publish'])->name('report_cards.publish');
        Route::get('report_cards/{report}/pdf',      [ReportCardController::class,'exportPdf'])->name('report_cards.pdf');

        // Report Card Skills (per report)
        Route::prefix('report_cards/{report_card}')->name('report_cards.skills.')->group(function () {
            Route::get('skills',              [ReportCardSkillController::class,'index'])->name('index');
            Route::get('skills/create',       [ReportCardSkillController::class,'create'])->name('create');
            Route::post('skills',             [ReportCardSkillController::class,'store'])->name('store');
            Route::get('skills/{skill}/edit', [ReportCardSkillController::class,'edit'])->name('edit');
            Route::put('skills/{skill}',      [ReportCardSkillController::class,'update'])->name('update');
            Route::delete('skills/{skill}',   [ReportCardSkillController::class,'destroy'])->name('destroy');
        });

        // Behaviour
        Route::resource('behaviours', BehaviourController::class);
        Route::resource('student-behaviours', StudentBehaviourController::class);

        // Student skills grading
        Route::get('skills/grade',  [StudentSkillGradeController::class,'index'])->name('skills.grade.index');
        Route::post('skills/grade', [StudentSkillGradeController::class,'store'])->name('skills.grade.store');
    });

    // Exams: types
    Route::middleware(['auth', 'role:Super Admin|Admin|Secretary|Teacher|teacher'])
        ->prefix('academics')
        ->as('academics.')
        ->group(function () {
            Route::resource('exam-types',  ExamTypeController::class)
                ->names('exams.types')->only(['index','store','update','destroy']);
        });

    /*
    |----------------------------------------------------------------------
    | Transport
    |----------------------------------------------------------------------
    */
    Route::prefix('transport')->name('transport.')
        ->middleware('role:Super Admin|Admin|Secretary|Driver|Senior Teacher|Deputy Senior Teacher')
        ->group(function () {

            Route::get('/', [TransportController::class, 'index'])->name('index');

            // Actions
            Route::post('/assign-driver',                       [TransportController::class, 'assignDriver'])->name('assign.driver');

            // Resources
            Route::resource('vehicles',VehicleController::class)->except(['show']);
            Route::get('trips/{trip}/assign', [TripController::class, 'assign'])->name('trips.assign');
            Route::post('trips/{trip}/assign', [TripController::class, 'assignStore'])->name('trips.assign.store');
            Route::post('trips/{trip}/assign/points', [TripController::class, 'assignUpdatePoints'])->name('trips.assign.points');
            Route::post('trips/{trip}/assign/duplicate-leg', [TripController::class, 'assignDuplicateLeg'])->name('trips.assign.duplicate-leg');
            Route::get('trips/{trip}/assign/search', [TripController::class, 'assignSearch'])->name('trips.assign.search');
            Route::get('trips/{trip}/assign/suggest', [TripController::class, 'assignSuggest'])->name('trips.assign.suggest');
            Route::delete('trips/{trip}/assign/{student}', [TripController::class, 'unassign'])->name('trips.unassign');
            Route::resource('trips', TripController::class)->except(['show']);
            Route::post('dropoffpoints/resolve', [DropOffPointController::class, 'resolve'])->name('dropoffpoints.resolve');
            Route::resource('dropoffpoints', DropOffPointController::class);
            Route::get('student-dropoffs', [StudentDropOffController::class, 'index'])->name('student-dropoffs.index');
            Route::post('student-dropoffs', [StudentDropOffController::class, 'update'])->name('student-dropoffs.update');
            Route::get('student-assignments/search', [StudentAssignmentController::class, 'search'])->name('student-assignments.search');
            Route::get('student-assignments/quote-amount', [StudentAssignmentController::class, 'quoteAmount'])->name('student-assignments.quote-amount');
            Route::get('student-assignments/bulk/assign', [StudentAssignmentController::class, 'bulkAssign'])->name('student-assignments.bulk-assign');
            Route::post('student-assignments/bulk/assign', [StudentAssignmentController::class, 'bulkAssignStore'])->name('student-assignments.bulk-assign.store');
            Route::resource('student-assignments', StudentAssignmentController::class)
                ->parameters(['student-assignments' => 'student_assignment']);

            // Import & Template for dropoff points
            Route::get('dropoffpoints/import',   [DropOffPointController::class, 'importForm'])->name('dropoffpoints.import.form');
            Route::post('dropoffpoints/import',  [DropOffPointController::class, 'import'])->name('dropoffpoints.import');
            Route::get('dropoffpoints/template', [DropOffPointController::class, 'template'])->name('dropoffpoints.template');

            // Trip Attendance
            Route::get('trips/{trip}/attendance', [\App\Http\Controllers\Transport\TripAttendanceController::class, 'create'])->name('trip-attendance.create');
            Route::post('trips/{trip}/attendance', [\App\Http\Controllers\Transport\TripAttendanceController::class, 'store'])->name('trip-attendance.store');
            Route::get('trips/{trip}/attendance/history', [\App\Http\Controllers\Transport\TripAttendanceController::class, 'index'])->name('trip-attendance.index');

            // Driver Change Requests
            Route::resource('driver-change-requests', \App\Http\Controllers\Transport\DriverChangeRequestController::class)
                ->parameters(['driver-change-requests' => 'driverChangeRequest']);
            Route::post('driver-change-requests/{driverChangeRequest}/approve', [\App\Http\Controllers\Transport\DriverChangeRequestController::class, 'approve'])->name('driver-change-requests.approve');
            Route::post('driver-change-requests/{driverChangeRequest}/reject', [\App\Http\Controllers\Transport\DriverChangeRequestController::class, 'reject'])->name('driver-change-requests.reject');

            // Special Assignments
            Route::resource('special-assignments', \App\Http\Controllers\Transport\TransportSpecialAssignmentController::class)
                ->parameters(['special-assignments' => 'transportSpecialAssignment']);
            Route::post('special-assignments/{transportSpecialAssignment}/approve', [\App\Http\Controllers\Transport\TransportSpecialAssignmentController::class, 'approve'])->name('special-assignments.approve');
            Route::post('special-assignments/{transportSpecialAssignment}/reject', [\App\Http\Controllers\Transport\TransportSpecialAssignmentController::class, 'reject'])->name('special-assignments.reject');
            Route::post('special-assignments/{transportSpecialAssignment}/cancel', [\App\Http\Controllers\Transport\TransportSpecialAssignmentController::class, 'cancel'])->name('special-assignments.cancel');

            // Transport Assignment Import (admin only — can sync billed amounts)
            Route::middleware('role:Super Admin|Admin|Secretary')->group(function () {
                Route::get('import', [\App\Http\Controllers\Transport\TransportImportController::class, 'importForm'])->name('import.form');
                Route::post('import/preview', [\App\Http\Controllers\Transport\TransportImportController::class, 'preview'])->name('import.preview');
                Route::get('import/preview', fn() => redirect()->route('transport.import.form')->with('error', 'Please upload a file to preview.'))->name('import.preview.redirect');
                Route::post('import/process', [\App\Http\Controllers\Transport\TransportImportController::class, 'import'])->name('import.process');
                Route::get('import/log/{id}', [\App\Http\Controllers\Transport\TransportImportController::class, 'showLog'])->name('import.log');
                Route::get('import/template', [\App\Http\Controllers\Transport\TransportImportController::class, 'downloadTemplate'])->name('import.template');
            });

            // Daily Transport List
            Route::get('daily-list', [\App\Http\Controllers\Transport\DailyTransportListController::class, 'index'])->name('daily-list.index');
            Route::get('daily-list/download', [\App\Http\Controllers\Transport\DailyTransportListController::class, 'downloadExcel'])->name('daily-list.download');
            Route::get('daily-list/print', [\App\Http\Controllers\Transport\DailyTransportListController::class, 'printList'])->name('daily-list.print');
            Route::get('daily-list/print-vehicle/{vehicle}', [\App\Http\Controllers\Transport\DailyTransportListController::class, 'printVehicle'])->name('daily-list.print-vehicle');
        });

        // Driver-specific routes
        Route::prefix('driver')->name('driver.')
            ->middleware('role:Driver')
            ->group(function () {
                Route::get('/', [\App\Http\Controllers\Driver\DriverController::class, 'index'])->name('index');
                Route::get('trips/{trip}', [\App\Http\Controllers\Driver\DriverController::class, 'showTrip'])->name('trips.show');
                Route::get('transport-sheet', [\App\Http\Controllers\Driver\DriverController::class, 'transportSheet'])->name('transport-sheet');
                Route::get('transport-sheet/trip/{trip}', [\App\Http\Controllers\Driver\DriverController::class, 'transportSheet'])->name('transport-sheet.trip');
            });

    /*
    |----------------------------------------------------------------------
    | Staff / HR
    |----------------------------------------------------------------------
    */
    Route::prefix('staff')->name('staff.')
        ->middleware('role:Super Admin|Admin|Secretary')
        ->group(function () {
            // CRUD - Index and Create (must come before {id})
            Route::get('/',          [StaffController::class, 'index'])->name('index');
            Route::get('/create',    [StaffController::class, 'create'])->name('create');
            Route::post('/',         [StaffController::class, 'store'])->name('store');

            Route::prefix('registrations')->name('registrations.')->group(function () {
                Route::get('/', [StaffRegistrationController::class, 'index'])->name('index');
                Route::get('/{registration}', [StaffRegistrationController::class, 'show'])->name('show');
                Route::post('/{registration}/approve', [StaffRegistrationController::class, 'approve'])->name('approve');
                Route::post('/{registration}/reject', [StaffRegistrationController::class, 'reject'])->name('reject');
            });

            // Bulk Upload (new two-step + legacy) + Template (must come before {id})
            Route::get('/upload',         [StaffController::class, 'showUploadForm'])->name('upload.form');
            Route::post('/upload/parse',  [StaffController::class, 'uploadParse'])->name('upload.parse');   // preview
            Route::post('/upload/commit', [StaffController::class, 'uploadCommit'])->name('upload.commit'); // finalize
            Route::post('/upload',        [StaffController::class, 'handleUpload'])->name('upload.handle'); // legacy
            Route::get('/template',       [StaffController::class, 'template'])->name('template');
            Route::get('/bank-branches',  [StaffController::class, 'bankBranches'])->name('bank-branches');
            Route::match(['get', 'post'], '/export', [\App\Http\Controllers\DirectoryExportController::class, 'exportStaff'])->name('export');

            // Leave Management (must come before {id})
            Route::prefix('leave-types')->name('leave-types.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\LeaveTypeController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Hr\LeaveTypeController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Hr\LeaveTypeController::class, 'store'])->name('store');
                Route::get('/{leaveType}/edit', [\App\Http\Controllers\Hr\LeaveTypeController::class, 'edit'])->name('edit');
                Route::put('/{leaveType}', [\App\Http\Controllers\Hr\LeaveTypeController::class, 'update'])->name('update');
                Route::delete('/{leaveType}', [\App\Http\Controllers\Hr\LeaveTypeController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('leave-requests')->name('leave-requests.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'store'])->name('store');
                Route::get('/{leaveRequest}', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'show'])->name('show');
                Route::post('/{leaveRequest}/approve', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'approve'])->name('approve');
                Route::post('/{leaveRequest}/reject', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'reject'])->name('reject');
                Route::post('/{leaveRequest}/cancel', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'cancel'])->name('cancel');
            });

            Route::prefix('leave-balances')->name('leave-balances.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\StaffLeaveBalanceController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Hr\StaffLeaveBalanceController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Hr\StaffLeaveBalanceController::class, 'store'])->name('store');
                Route::get('/{staff}', [\App\Http\Controllers\Hr\StaffLeaveBalanceController::class, 'show'])->name('show');
                Route::put('/{balance}', [\App\Http\Controllers\Hr\StaffLeaveBalanceController::class, 'update'])->name('update');
            });

            // Staff Attendance (must come before {id})
            Route::prefix('attendance')->name('attendance.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'index'])->name('index');
                Route::post('/bulk-mark', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'bulkMark'])->name('bulk-mark');
                Route::get('/report', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'report'])->name('report');
                Route::get('/gate-logs', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'gateLogs'])->name('gate-logs');
            });

            // Staff Document Management (must come before {id})
            Route::prefix('documents')->name('documents.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\StaffDocumentController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Hr\StaffDocumentController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Hr\StaffDocumentController::class, 'store'])->name('store');
                Route::get('/{document}', [\App\Http\Controllers\Hr\StaffDocumentController::class, 'show'])->name('show');
                Route::get('/{document}/download', [\App\Http\Controllers\Hr\StaffDocumentController::class, 'download'])->name('download');
                Route::delete('/{document}', [\App\Http\Controllers\Hr\StaffDocumentController::class, 'destroy'])->name('destroy');
            });

            // CRUD - Individual staff routes (must come AFTER all specific routes)
            Route::get('/{id}/archive', [StaffController::class, 'showArchiveForm'])->name('archive.form');
            Route::patch('/{id}/archive', [StaffController::class, 'archive'])->name('archive');
            Route::patch('/{id}/restore', [StaffController::class, 'restore'])->name('restore');
            Route::get('/{id}',      [StaffController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [StaffController::class, 'edit'])->name('edit');
            Route::put('/{id}',      [StaffController::class, 'update'])->name('update');

            // Bulk supervisor assignment
            Route::post('/bulk-assign-supervisor', [StaffController::class, 'bulkAssignSupervisor'])->name('bulk-assign-supervisor');
            
            // Resend Login Credentials
            Route::post('/{id}/resend-credentials', [StaffController::class, 'resendCredentials'])->name('resend-credentials');
            
            // Reset Password
            Route::post('/{id}/reset-password', [StaffController::class, 'resetPassword'])->name('reset-password');
        });

    // HR Management - Roles & Lookups (moved from settings)
    Route::prefix('hr')->name('hr.')
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher')
        ->group(function () {
            Route::get('/', fn() => redirect()->route('staff.index'))->name('index');
            
            // Combined Roles & HR Lookups page — Super Admin and Director only
            Route::middleware('role:Super Admin|Director')->group(function () {
                Route::get('/access-lookups', [RolePermissionController::class, 'accessAndLookups'])->name('access-lookups');
                Route::get('/roles',         [RolePermissionController::class, 'listRoles'])->name('roles.index');
                Route::get('/roles/{role}',  [RolePermissionController::class, 'index'])->name('roles.edit');
                Route::post('/roles/{role}/permissions', [RolePermissionController::class, 'update'])->name('roles.permissions.update');
            });

            // HR Reports
            Route::prefix('reports')->name('reports.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hr\StaffReportController::class, 'index'])->name('index');
                Route::get('/directory', [\App\Http\Controllers\Hr\StaffReportController::class, 'exportDirectory'])->name('directory');
                Route::get('/department', [\App\Http\Controllers\Hr\StaffReportController::class, 'departmentReport'])->name('department');
                Route::get('/category', [\App\Http\Controllers\Hr\StaffReportController::class, 'categoryReport'])->name('category');
                Route::get('/new-hires', [\App\Http\Controllers\Hr\StaffReportController::class, 'newHiresReport'])->name('new-hires');
                Route::get('/terminations', [\App\Http\Controllers\Hr\StaffReportController::class, 'terminationsReport'])->name('terminations');
                Route::get('/turnover', [\App\Http\Controllers\Hr\StaffReportController::class, 'turnoverAnalysis'])->name('turnover');
            });

            // HR Analytics Dashboard
            Route::get('/analytics', [\App\Http\Controllers\Hr\HRAnalyticsController::class, 'index'])->name('analytics.index');

            // Payroll stays with Super Admin, Director, and Secretary.
            Route::prefix('payroll')->name('payroll.')->middleware('role:Super Admin|Director|Secretary')->group(function () {
                // Salary Structures
                Route::resource('salary-structures', \App\Http\Controllers\Hr\SalaryStructureController::class);
                
                // Payroll Periods
                Route::resource('periods', \App\Http\Controllers\Hr\PayrollPeriodController::class);
                Route::post('/periods/{id}/process', [\App\Http\Controllers\Hr\PayrollPeriodController::class, 'process'])->name('periods.process');
                Route::post('/periods/{id}/approve', [\App\Http\Controllers\Hr\PayrollPeriodController::class, 'approve'])->name('periods.approve');
                Route::post('/periods/{id}/recalculate', [\App\Http\Controllers\Hr\PayrollPeriodController::class, 'recalculate'])->name('periods.recalculate');
                Route::post('/periods/{id}/lock', [\App\Http\Controllers\Hr\PayrollPeriodController::class, 'lock'])->name('periods.lock');
                Route::post('/periods/{id}/mark-paid', [\App\Http\Controllers\Hr\PayrollPeriodController::class, 'markPaid'])->name('periods.mark-paid');
                Route::post('/periods/{id}/records/mark-paid', [\App\Http\Controllers\Hr\PayrollPeriodController::class, 'markRecordsPaid'])->name('periods.records.mark-paid');

                // Exports
                Route::get('/periods/{id}/exports/imbank', [\App\Http\Controllers\Hr\PayrollExportsController::class, 'imbank'])->name('periods.exports.imbank');
                Route::get('/periods/{id}/exports/nssf', [\App\Http\Controllers\Hr\PayrollExportsController::class, 'nssf'])->name('periods.exports.nssf');
                Route::get('/periods/{id}/exports/shif', [\App\Http\Controllers\Hr\PayrollExportsController::class, 'shif'])->name('periods.exports.shif');
                Route::get('/periods/{id}/exports/kra-paye', [\App\Http\Controllers\Hr\PayrollExportsController::class, 'kraPaye'])->name('periods.exports.kra_paye');
                Route::get('/periods/{id}/exports/kra-paye-itax', [\App\Http\Controllers\Hr\PayrollExportsController::class, 'kraPayeItax'])->name('periods.exports.kra_paye_itax');
                Route::get('/periods/{id}/exports/mpesa', [\App\Http\Controllers\Hr\PayrollExportsController::class, 'mpesa'])->name('periods.exports.mpesa');

                // Imports
                Route::get('/imports/budget', [\App\Http\Controllers\Hr\PayrollImportsController::class, 'budgetForm'])->name('imports.budget.form');
                Route::post('/imports/budget/parse', [\App\Http\Controllers\Hr\PayrollImportsController::class, 'budgetParse'])->name('imports.budget.parse');
                Route::post('/imports/budget/commit', [\App\Http\Controllers\Hr\PayrollImportsController::class, 'budgetCommit'])->name('imports.budget.commit');
                
                // Payroll Records
                Route::get('/records/export-excel', [\App\Http\Controllers\Hr\PayrollRecordController::class, 'exportExcel'])->name('records.export-excel');
                Route::get('/records/export-pdf', [\App\Http\Controllers\Hr\PayrollRecordController::class, 'exportPdf'])
                    ->middleware('long_pdf_export')
                    ->name('records.export-pdf');
                Route::resource('records', \App\Http\Controllers\Hr\PayrollRecordController::class);
                Route::post('/records/{id}/cancel', [\App\Http\Controllers\Hr\PayrollRecordController::class, 'cancel'])->name('records.cancel');
                Route::get('/records/{id}/payslip', [\App\Http\Controllers\Hr\PayslipController::class, 'show'])->name('records.payslip');
                Route::get('/records/{id}/payslip/download', [\App\Http\Controllers\Hr\PayslipController::class, 'download'])->name('records.payslip.download');
                
                // Staff Advances
                Route::resource('advances', \App\Http\Controllers\Hr\StaffAdvanceController::class);
                Route::post('/advances/{id}/approve', [\App\Http\Controllers\Hr\StaffAdvanceController::class, 'approve'])->name('advances.approve');
                Route::post('/advances/{id}/repayment', [\App\Http\Controllers\Hr\StaffAdvanceController::class, 'recordRepayment'])->name('advances.repayment');
                
                // Deduction Types
                Route::resource('deduction-types', \App\Http\Controllers\Hr\DeductionTypeController::class);
                
                // Custom Deductions
                Route::resource('custom-deductions', \App\Http\Controllers\Hr\CustomDeductionController::class);
                Route::post('/custom-deductions/{id}/suspend', [\App\Http\Controllers\Hr\CustomDeductionController::class, 'suspend'])->name('custom-deductions.suspend');
                Route::post('/custom-deductions/{id}/activate', [\App\Http\Controllers\Hr\CustomDeductionController::class, 'activate'])->name('custom-deductions.activate');
            });
        });

    // System Reports
    Route::prefix('reports')
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Director')
        ->name('reports.')
        ->group(function () {
            Route::get('/phone-normalization', [PhoneNormalizationReportController::class, 'index'])
                ->name('phone-normalization.index');
        });

    // Academic Heatmaps (Lower/Upper Campus)
    Route::prefix('reports/heatmaps')
        ->middleware('role:Super Admin|Admin|Senior Teacher|Director')
        ->name('reports.heatmaps.')
        ->group(function () {
            Route::get('/{campus}', [\App\Http\Controllers\Reports\HeatmapController::class, 'show'])
                ->name('show');
        });

    // Weekly Reports
    Route::prefix('weekly-reports')
        ->middleware('role:Super Admin|Admin|Senior Teacher|Teacher|teacher')
        ->group(function () {
            Route::get('/class-reports', [\App\Http\Controllers\Reports\ClassReportController::class, 'index'])->name('reports.class-reports.index');
            Route::get('/class-reports/create', [\App\Http\Controllers\Reports\ClassReportController::class, 'create'])->name('reports.class-reports.create');
            Route::post('/class-reports', [\App\Http\Controllers\Reports\ClassReportController::class, 'store'])->name('reports.class-reports.store');

            Route::get('/subject-reports', [\App\Http\Controllers\Reports\SubjectReportController::class, 'index'])->name('reports.subject-reports.index');
            Route::get('/subject-reports/create', [\App\Http\Controllers\Reports\SubjectReportController::class, 'create'])->name('reports.subject-reports.create');
            Route::post('/subject-reports', [\App\Http\Controllers\Reports\SubjectReportController::class, 'store'])->name('reports.subject-reports.store');

            Route::get('/staff-weekly', [\App\Http\Controllers\Reports\StaffWeeklyController::class, 'index'])->name('reports.staff-weekly.index');
            Route::get('/staff-weekly/create', [\App\Http\Controllers\Reports\StaffWeeklyController::class, 'create'])->name('reports.staff-weekly.create');
            Route::post('/staff-weekly', [\App\Http\Controllers\Reports\StaffWeeklyController::class, 'store'])->name('reports.staff-weekly.store');

            Route::get('/student-followups', [\App\Http\Controllers\Reports\StudentFollowupController::class, 'index'])->name('reports.student-followups.index');
            Route::get('/student-followups/create', [\App\Http\Controllers\Reports\StudentFollowupController::class, 'create'])->name('reports.student-followups.create');
            Route::post('/student-followups', [\App\Http\Controllers\Reports\StudentFollowupController::class, 'store'])->name('reports.student-followups.store');

            Route::get('/operations-facilities', [\App\Http\Controllers\Reports\OperationsFacilityController::class, 'index'])->name('reports.operations-facilities.index');
            Route::get('/operations-facilities/create', [\App\Http\Controllers\Reports\OperationsFacilityController::class, 'create'])->name('reports.operations-facilities.create');
            Route::post('/operations-facilities', [\App\Http\Controllers\Reports\OperationsFacilityController::class, 'store'])->name('reports.operations-facilities.store');
        });

    /*
    |--------------------------------------------------------------------------
    | Senior Teacher Assignments (Admin/Super Admin Only)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/senior-teacher-assignments')->name('admin.senior_teacher_assignments.')
        ->middleware('role:Super Admin|Admin')
        ->group(function () {
            Route::get('/', [SeniorTeacherAssignmentController::class, 'index'])->name('index');
            Route::get('/{id}/edit', [SeniorTeacherAssignmentController::class, 'edit'])->name('edit');
            Route::put('/{id}/campus', [SeniorTeacherAssignmentController::class, 'updateCampus'])->name('update_campus');
            Route::put('/{id}/classrooms', [SeniorTeacherAssignmentController::class, 'updateClassrooms'])->name('update_classrooms');
        });

    // Supervisor routes (for supervisors to access their subordinates' data)
    Route::prefix('supervisor')->name('supervisor.')
        ->middleware('auth')
        ->group(function () {
            // Leave Requests (supervisors can approve their subordinates' leaves)
            Route::get('/leave-requests', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'index'])->name('leave-requests.index');
            Route::get('/leave-requests/{leaveRequest}', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'show'])->name('leave-requests.show');
            Route::post('/leave-requests/{leaveRequest}/approve', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'approve'])->name('leave-requests.approve');
            Route::post('/leave-requests/{leaveRequest}/reject', [\App\Http\Controllers\Hr\LeaveRequestController::class, 'reject'])->name('leave-requests.reject');
            
            // Staff Attendance (supervisors can view their subordinates' attendance)
            Route::get('/attendance', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/attendance/report', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'report'])->name('attendance.report');
            Route::get('/attendance/gate-logs', [\App\Http\Controllers\Hr\StaffAttendanceController::class, 'gateLogs'])->name('attendance.gate-logs');
        });

    // HR Lookups standalone page (optional UI outside settings tab)
    Route::get('/lookups', [LookupController::class, 'index'])
        ->middleware('role:Super Admin|Director')
        ->name('lookups.index');

    // Lookups AJAX Endpoints
    Route::prefix('lookups')
        ->middleware('role:Super Admin|Director')
        ->group(function () {
            Route::post('/category',         [LookupController::class, 'storeCategory'])->name('lookups.category.store');
            Route::delete('/category/{id}',  [LookupController::class, 'deleteCategory'])->name('lookups.category.delete');

            Route::post('/department',        [LookupController::class, 'storeDepartment'])->name('lookups.department.store');
            Route::delete('/department/{id}', [LookupController::class, 'deleteDepartment'])->name('lookups.department.delete');

            Route::post('/job-title',        [LookupController::class, 'storeJobTitle'])->name('lookups.jobtitle.store');
            Route::delete('/job-title/{id}', [LookupController::class, 'deleteJobTitle'])->name('lookups.jobtitle.delete');

            Route::post('/custom-field',     [LookupController::class, 'storeCustomField'])->name('lookups.customfield.store');
            Route::delete('/custom-field/{id}', [LookupController::class, 'deleteCustomField'])->name('lookups.customfield.delete');
        });
    // ============ HR: Staff Profile Changes (Admin review) ============
    Route::middleware(['auth','role:Super Admin|Admin'])
        ->prefix('hr/profile-requests')
        ->name('hr.profile_requests.')
        ->group(function () {
            Route::get('/',            [\App\Http\Controllers\Hr\ProfileChangeController::class, 'index'])->name('index');
            Route::post('/approve-all', [\App\Http\Controllers\Hr\ProfileChangeController::class, 'approveAll'])->name('approve-all');
            Route::get('/{change}',    [\App\Http\Controllers\Hr\ProfileChangeController::class, 'show'])->name('show');
            Route::post('/{change}/approve', [\App\Http\Controllers\Hr\ProfileChangeController::class, 'approve'])->name('approve');
            Route::post('/{change}/reject',  [\App\Http\Controllers\Hr\ProfileChangeController::class, 'reject'])->name('reject');
        });

    /*
    |----------------------------------------------------------------------
    | Settings (includes Roles & HR lookups tab)
    |----------------------------------------------------------------------
    */
    Route::prefix('settings')->name('settings.')
        ->middleware('role:Super Admin|Admin|Secretary')
        ->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');

            // Gallery management (login backgrounds)
            Route::post('/gallery/upload', [GalleryController::class, 'upload'])->name('gallery.upload');
            Route::post('/gallery/{galleryImage}/set-login', [GalleryController::class, 'setLoginBackground'])->name('gallery.set-login');
            Route::delete('/gallery/{galleryImage}', [GalleryController::class, 'destroy'])->name('gallery.destroy');
            Route::post('/gallery/reorder', [GalleryController::class, 'reorder'])->name('gallery.reorder');

            // Branding / General / Regional / System / IDs
            Route::post('/update-branding', [SettingController::class, 'updateBranding'])->name('update.branding');
            Route::post('/update-general',  [SettingController::class, 'updateSettings'])->name('update.general');
            Route::post('/update-regional', [SettingController::class, 'updateRegional'])->name('update.regional');
            Route::post('/update-system',   [SettingController::class, 'updateSystem'])->name('update.system');
            Route::post('/mobile-apk',      [SettingController::class, 'uploadMobileApk'])->name('mobile-apk.upload');
            Route::post('/id-settings',     [SettingController::class, 'updateIdSettings'])->name('ids.save');

            // Modules update
            Route::post('/update-features', [SettingController::class, 'updateFeatures'])->name('update.features');
            Route::post('/update-modules',  [SettingController::class, 'updateModules'])->name('update.modules');

            // Report cards & exam analytics toggles
            Route::get('/academic-reports', [SettingController::class, 'academicReports'])->name('academic-reports.index');
            Route::post('/academic-reports', [SettingController::class, 'updateAcademicReports'])->name('academic-reports.update');
        });

    // Academic Config (Years, Terms)
    Route::prefix('settings')->name('settings.')->middleware('role:Super Admin|Admin|Secretary')->group(function () {
        // School Days Management
        Route::prefix('school-days')->name('school-days.')->group(function () {
            Route::get('/', [SchoolDayController::class, 'index'])->name('index');
            Route::post('/generate-holidays', [SchoolDayController::class, 'generateHolidays'])->name('generate-holidays');
            Route::post('/', [SchoolDayController::class, 'store'])->name('store');
            Route::delete('/{schoolDay}', [SchoolDayController::class, 'destroy'])->name('destroy');
        });

        Route::get('academic', [AcademicConfigController::class, 'index'])->name('academic.index');

        // Year
        Route::get('academic/year/create',        [AcademicConfigController::class, 'createYear'])->name('academic.year.create');
        Route::post('academic/year',              [AcademicConfigController::class, 'storeYear'])->name('academic.year.store');
        Route::get('academic/year/{year}/edit',   [AcademicConfigController::class, 'editYear'])->name('academic.year.edit');
        Route::put('academic/year/{year}',        [AcademicConfigController::class, 'updateYear'])->name('academic.year.update');
        Route::delete('academic/year/{year}',     [AcademicConfigController::class, 'destroyYear'])->name('academic.year.destroy');

        // Term
        Route::get('academic/term/create',        [AcademicConfigController::class, 'createTerm'])->name('academic.term.create');
        Route::post('academic/term',              [AcademicConfigController::class, 'storeTerm'])->name('academic.term.store');
        Route::get('academic/term/{term}/edit',   [AcademicConfigController::class, 'editTerm'])->name('academic.term.edit');
        Route::put('academic/term/{term}',        [AcademicConfigController::class, 'updateTerm'])->name('academic.term.update');
        Route::delete('academic/term/{term}',     [AcademicConfigController::class, 'destroyTerm'])->name('academic.term.destroy');
        Route::get('academic/term-holidays',      [AcademicConfigController::class, 'termHolidays'])->name('academic.term-holidays');
        Route::post('academic/term-holidays',     [AcademicConfigController::class, 'storeTermHoliday'])->name('academic.term-holidays.store');
        Route::put('academic/term-holidays/{schoolDay}', [AcademicConfigController::class, 'updateTermHoliday'])->name('academic.term-holidays.update');
    });

    // Settings → Placeholders management
    Route::prefix('settings/placeholders')
        ->name('settings.placeholders.')
        ->middleware('role:Super Admin|Admin|Secretary')
        ->group(function () {
            Route::get('/',                 [PlaceholderController::class, 'index'])->name('index');
            Route::get('/create',           [PlaceholderController::class, 'create'])->name('create');
            Route::post('/store',           [PlaceholderController::class, 'store'])->name('store');
            Route::get('/{placeholder}/edit',[PlaceholderController::class, 'edit'])->name('edit');
            Route::put('/{placeholder}',    [PlaceholderController::class, 'update'])->name('update');
            Route::delete('/{placeholder}', [PlaceholderController::class, 'destroy'])->name('destroy');
        });

    /*
    |----------------------------------------------------------------------
    | Students
    |----------------------------------------------------------------------
    */
    // Specific routes must be defined BEFORE resource routes to avoid conflicts
    Route::get('/students/bulk-upload',   [StudentController::class, 'bulkForm'])->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk');
    Route::post('/students/bulk-parse',   [StudentController::class, 'bulkParse'])->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.parse');
    Route::post('/students/bulk-import',  [StudentController::class, 'bulkImport'])->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.import');
    Route::get('/students/bulk-template', [StudentController::class, 'bulkTemplate'])->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.template');
    
    // Update existing students import
    Route::get('/students/update-import', [StudentController::class, 'updateImportForm'])->middleware('role:Super Admin|Admin|Secretary')->name('students.update-import');
    Route::get('/students/update-import/template', [StudentController::class, 'updateImportTemplate'])->middleware('role:Super Admin|Admin|Secretary')->name('students.update-import.template');
    Route::post('/students/update-import/preview', [StudentController::class, 'updateImportPreview'])->middleware('role:Super Admin|Admin|Secretary')->name('students.update-import.preview');
    Route::post('/students/update-import/process', [StudentController::class, 'updateImportProcess'])->middleware('role:Super Admin|Admin|Secretary')->name('students.update-import.process');
    
    // Bulk category assignment
    Route::get('/students/bulk-assign-categories', [StudentController::class, 'bulkAssignCategories'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.assign-categories');
    Route::post('/students/bulk-assign-categories', [StudentController::class, 'processBulkCategoryAssignment'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.assign-categories.process');

// Family update links (admin)
Route::get('/admin/family-update', [FamilyUpdateController::class, 'adminIndex'])
    ->middleware('role:Super Admin|Admin|Secretary')->name('family-update.admin.index');
Route::post('/admin/family-update/reset-all', [FamilyUpdateController::class, 'resetAll'])
    ->middleware('role:Super Admin|Admin|Secretary')->name('family-update.admin.reset-all');
Route::post('/families/{family}/update-link/reset', [FamilyUpdateController::class, 'reset'])
    ->middleware('role:Super Admin|Admin|Secretary')->name('families.update-link.reset');
Route::get('/families/{family}/update-link', [FamilyUpdateController::class, 'showLink'])
    ->middleware('role:Super Admin|Admin|Secretary')->name('families.update-link.show');

    // Bulk stream assignment - MUST be before resource route to avoid conflicts
    Route::get('/students/bulk-assign-streams', [StudentController::class, 'bulkAssignStreams'])
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')->name('students.bulk.assign-streams');
    Route::post('/students/bulk-assign-streams', [StudentController::class, 'processBulkStreamAssignment'])
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')->name('students.bulk.assign-streams.process');

    // Archived list must be defined before the resource route to avoid being captured by /students/{student}
    Route::get('/students/archived', [StudentController::class, 'archived'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.archived');

    Route::get('/students/alumni', [StudentController::class, 'alumni'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.alumni');
    
    // Note: legacy "alumni-and-archived" combined view removed in favor of separate lists:
    // /students/alumni and /students/archived

    // Parents contact list (child, class, admission, father/mother name, phone, email, whatsapp)
    Route::get('/students/parents-contact', [StudentController::class, 'parentsContact'])
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|Senior Teacher|Deputy Senior Teacher')->name('students.parents-contact');

    // Parent credentials management — must be before students resource or {student}=parent-credentials → 404
    Route::get('/students/parent-credentials', [\App\Http\Controllers\Students\ParentCredentialsManageController::class, 'index'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials');
    Route::get('/parents/credentials', fn () => redirect()->route('students.parent-credentials'))
        ->middleware('role:Super Admin|Admin|Secretary')->name('parents.credentials');
    Route::post('/students/parent-credentials/send', [\App\Http\Controllers\Students\ParentCredentialsManageController::class, 'send'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.send');
    Route::post('/students/parent-credentials/bulk-send', [\App\Http\Controllers\Students\ParentCredentialsManageController::class, 'bulkSend'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.bulk-send');
    Route::post('/students/parent-credentials/reset-password', [\App\Http\Controllers\Students\ParentCredentialsManageController::class, 'resetPassword'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.reset-password');
    Route::post('/students/parent-credentials/pin-help', [\App\Http\Controllers\Students\ParentCredentialsManageController::class, 'sendPinHelp'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.pin-help');
    Route::post('/students/parent-credentials/forced-action', [\App\Http\Controllers\Students\ParentCredentialsManageController::class, 'assignForcedAction'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.forced-action');

    // Duplicate admission report + live check — must be before students resource
    Route::get('/students/duplicate-report', [\App\Http\Controllers\Students\StudentDuplicateReportController::class, 'index'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.duplicate-report');
    Route::get('/students/duplicate-check', [\App\Http\Controllers\Students\StudentDuplicateReportController::class, 'check'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.duplicate-check');

    // Enrollment by class (boys/girls) — must be before students resource
    Route::get('/students/enrollment-report', [\App\Http\Controllers\Students\EnrollmentReportController::class, 'index'])
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')->name('students.enrollment-report');
    Route::get('/students/enrollment-report/export-excel', [\App\Http\Controllers\Students\EnrollmentReportController::class, 'exportExcel'])
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')->name('students.enrollment-report.export-excel');
    Route::get('/students/enrollment-report/export-pdf', [\App\Http\Controllers\Students\EnrollmentReportController::class, 'exportPdf'])
        ->middleware(['role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher', 'long_pdf_export'])
        ->name('students.enrollment-report.export-pdf');

    // Export filtered list (must be before students resource — otherwise {student}=export)
    Route::match(['get', 'post'], '/students/export', [\App\Http\Controllers\DirectoryExportController::class, 'exportStudents'])
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|Senior Teacher|Deputy Senior Teacher')->name('students.export');
    
    // AJAX endpoint for student details
    Route::get('/students/{id}/details-ajax', [StudentController::class, 'detailsAjax'])
        ->middleware('role:Super Admin|Admin|Secretary')
        ->name('students.details-ajax');

    // Create must be registered before show. Otherwise GET /students/create is
    // captured as students.show with {student}=create and resolveRouteBinding 404s.
    Route::resource('students', StudentController::class)
        ->only(['create', 'store', 'edit', 'update'])
        ->whereNumber('student')
        ->middleware('role:Super Admin|Admin|Secretary|Teacher');

    Route::resource('students', StudentController::class)
        ->only(['index', 'show'])
        ->whereNumber('student')
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|Senior Teacher|Deputy Senior Teacher');

    Route::post('/students/{id}/archive', [StudentController::class, 'archive'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.archive');

    Route::post('/students/{id}/restore', [StudentController::class, 'restore'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.restore');

    Route::post('/students/{id}/parent-credentials/reset', [ParentCredentialsController::class, 'reset'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.reset');
    Route::post('/students/{id}/parent-credentials/require-password-change', [ParentCredentialsController::class, 'requirePasswordChange'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.parent-credentials.require-password-change');

    Route::get('/users/require-password-change', [\App\Http\Controllers\Users\ForcePasswordChangeController::class, 'index'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('users.require-password-change');
    Route::post('/users/require-password-change', [\App\Http\Controllers\Users\ForcePasswordChangeController::class, 'store'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('users.require-password-change.store');
    Route::get('/users/require-google-link', [\App\Http\Controllers\Users\ForceGoogleLinkController::class, 'index'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('users.require-google-link');
    Route::post('/users/require-google-link/mode', [\App\Http\Controllers\Users\ForceGoogleLinkController::class, 'updateMode'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('users.require-google-link.mode');
    Route::post('/users/require-google-link', [\App\Http\Controllers\Users\ForceGoogleLinkController::class, 'store'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('users.require-google-link.store');

    // Helper for cascading class → streams
    Route::post('/get-streams', [StudentController::class, 'getStreams'])
        ->middleware('role:Super Admin|Admin|Secretary|Teacher|Senior Teacher|Deputy Senior Teacher')->name('students.getStreams');

    // API-like search (inside auth)
    Route::get('/api/students/search', [StudentController::class, 'search'])
        ->middleware('role:Super Admin|Admin|Secretary|Teacher')->name('api.students.search');

    // Family-link preview for admission sibling mapping (inside auth)
    Route::get('/api/students/{student}/family-link-preview', [StudentController::class, 'familyLinkPreview'])
        ->middleware('role:Super Admin|Admin|Secretary|Teacher')->name('api.students.family-link-preview');
    
    // M-PESA JSON helpers (must NOT use /api/students/{id} — that path is reserved for Sanctum mobile API in routes/api.php)
    Route::get('/api/finance/students/{student}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'getStudentData'])
        ->middleware('role:Super Admin|Admin|Finance Officer|Accountant')->name('api.finance.students.show');
    Route::get('/api/finance/students/{student}/invoices', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'getStudentInvoices'])
        ->middleware('role:Super Admin|Admin|Finance Officer|Accountant')->name('api.finance.students.invoices');

    // Bulk assign (class/stream) + bulk archive/restore
    Route::post('/students/bulk-assign', [StudentController::class, 'bulkAssign'])
        ->middleware('role:Super Admin|Admin|Secretary|Senior Teacher|Deputy Senior Teacher')->name('students.bulk.assign');

    Route::post('/students/bulk-archive', [StudentController::class, 'bulkArchive'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.archive');

    Route::post('/students/bulk-restore', [StudentController::class, 'bulkRestore'])
        ->middleware('role:Super Admin|Admin|Secretary')->name('students.bulk.restore');

    // Student Categories management
    Route::resource('student-categories', StudentCategoryController::class)
        ->middleware('role:Super Admin|Admin|Secretary');

    // Student Records (Medical, Disciplinary, Activities, Academic History)
    Route::prefix('students/{student}')->name('students.')->group(function () {
        $studentRecordView = 'role:Super Admin|Admin|Secretary|Teacher|Senior Teacher|Deputy Senior Teacher';
        $studentRecordWrite = 'role:Super Admin|Admin|Secretary|Teacher';

        Route::get('medical-records', [MedicalRecordController::class, 'index'])->middleware($studentRecordView)->name('medical-records.index');
        Route::get('medical-records/create', [MedicalRecordController::class, 'create'])->middleware($studentRecordWrite)->name('medical-records.create');
        Route::post('medical-records', [MedicalRecordController::class, 'store'])->middleware($studentRecordWrite)->name('medical-records.store');
        Route::get('medical-records/{medicalRecord}', [MedicalRecordController::class, 'show'])->middleware($studentRecordView)->name('medical-records.show');
        Route::get('medical-records/{medicalRecord}/edit', [MedicalRecordController::class, 'edit'])->middleware($studentRecordWrite)->name('medical-records.edit');
        Route::put('medical-records/{medicalRecord}', [MedicalRecordController::class, 'update'])->middleware($studentRecordWrite)->name('medical-records.update');
        Route::delete('medical-records/{medicalRecord}', [MedicalRecordController::class, 'destroy'])->middleware($studentRecordWrite)->name('medical-records.destroy');

        Route::get('disciplinary-records', [DisciplinaryRecordController::class, 'index'])->middleware($studentRecordView)->name('disciplinary-records.index');
        Route::get('disciplinary-records/create', [DisciplinaryRecordController::class, 'create'])->middleware($studentRecordWrite)->name('disciplinary-records.create');
        Route::post('disciplinary-records', [DisciplinaryRecordController::class, 'store'])->middleware($studentRecordWrite)->name('disciplinary-records.store');
        Route::get('disciplinary-records/{disciplinaryRecord}', [DisciplinaryRecordController::class, 'show'])->middleware($studentRecordView)->name('disciplinary-records.show');
        Route::get('disciplinary-records/{disciplinaryRecord}/edit', [DisciplinaryRecordController::class, 'edit'])->middleware($studentRecordWrite)->name('disciplinary-records.edit');
        Route::put('disciplinary-records/{disciplinaryRecord}', [DisciplinaryRecordController::class, 'update'])->middleware($studentRecordWrite)->name('disciplinary-records.update');
        Route::delete('disciplinary-records/{disciplinaryRecord}', [DisciplinaryRecordController::class, 'destroy'])->middleware($studentRecordWrite)->name('disciplinary-records.destroy');

        Route::get('activities', [ExtracurricularActivityController::class, 'index'])->middleware($studentRecordView)->name('activities.index');
        Route::get('activities/create', [ExtracurricularActivityController::class, 'create'])->middleware($studentRecordWrite)->name('activities.create');
        Route::post('activities', [ExtracurricularActivityController::class, 'store'])->middleware($studentRecordWrite)->name('activities.store');
        Route::get('activities/{activity}', [ExtracurricularActivityController::class, 'show'])->middleware($studentRecordView)->name('activities.show');
        Route::get('activities/{activity}/edit', [ExtracurricularActivityController::class, 'edit'])->middleware($studentRecordWrite)->name('activities.edit');
        Route::put('activities/{activity}', [ExtracurricularActivityController::class, 'update'])->middleware($studentRecordWrite)->name('activities.update');
        Route::delete('activities/{activity}', [ExtracurricularActivityController::class, 'destroy'])->middleware($studentRecordWrite)->name('activities.destroy');

        Route::get('academic-history', [AcademicHistoryController::class, 'index'])->middleware($studentRecordView)->name('academic-history.index');
        Route::get('academic-history/create', [AcademicHistoryController::class, 'create'])->middleware($studentRecordWrite)->name('academic-history.create');
        Route::post('academic-history', [AcademicHistoryController::class, 'store'])->middleware($studentRecordWrite)->name('academic-history.store');
        Route::get('academic-history/{academicHistory}', [AcademicHistoryController::class, 'show'])->middleware($studentRecordView)->name('academic-history.show');
        Route::get('academic-history/{academicHistory}/edit', [AcademicHistoryController::class, 'edit'])->middleware($studentRecordWrite)->name('academic-history.edit');
        Route::put('academic-history/{academicHistory}', [AcademicHistoryController::class, 'update'])->middleware($studentRecordWrite)->name('academic-history.update');
        Route::delete('academic-history/{academicHistory}', [AcademicHistoryController::class, 'destroy'])->middleware($studentRecordWrite)->name('academic-history.destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Parent Info
    |----------------------------------------------------------------------
    */
    Route::resource('parent-info', ParentInfoController::class)
        ->except(['show'])
        ->middleware('role:Super Admin|Admin|Secretary');
    
    //families
    Route::prefix('families')->middleware('role:Super Admin|Admin|Secretary|Teacher')->group(function () {
        Route::middleware('role:Super Admin|Admin|Secretary')->group(function () {
            Route::get('/integrity-report/missing-contacts', [FamilyIntegrityReportController::class, 'missingContacts'])->name('families.integrity-report.missing-contacts');
            Route::get('/integrity-report', [FamilyIntegrityReportController::class, 'index'])->name('families.integrity-report');
            Route::post('/integrity-report/quick-parent-phones', [FamilyIntegrityReportController::class, 'quickUpdateParentPhones'])->name('families.integrity-report.quick-parent-phones');
        });
        Route::get('/',                [FamilyController::class,'index'])->name('families.index');
        Route::get('/populate-preview', [FamilyController::class,'populatePreview'])->name('families.populate-preview');
        Route::post('/populate-all',   [FamilyController::class,'populateFromPreview'])->name('families.populate'); // fix blank fields (with optional resolutions)
        Route::post('/bulk-delete',    [FamilyController::class,'bulkDestroy'])->name('families.bulk-destroy');
        Route::get('/link',            [FamilyController::class,'link'])->name('families.link');              // show link form
        Route::post('/link-students',   [FamilyController::class,'linkStudents'])->name('families.link.store'); // link two students
        Route::get('/{family}',        [FamilyController::class,'manage'])->name('families.manage');         // view + edit page
        Route::put('/{family}',        [FamilyController::class,'update'])->name('families.update');         // save guardian/phone/email (optional)
        Route::post('/{family}/attach',[FamilyController::class,'attachMember'])->name('families.attach');   // add student to family
        Route::post('/{family}/detach',[FamilyController::class,'detachMember'])->name('families.detach');   // remove student from family
        Route::delete('/{family}',     [FamilyController::class,'destroy'])->name('families.destroy');       // delete family
    });

    /*
    |----------------------------------------------------------------------
    | Online Admissions
    |----------------------------------------------------------------------
    */
    Route::prefix('online-admissions')->middleware('role:Super Admin|Admin|Secretary')->group(function () {
        Route::get('/', [OnlineAdmissionController::class, 'index'])->name('online-admissions.index');
        Route::get('/form-policies', [OnlineAdmissionController::class, 'editFormPolicies'])->name('online-admissions.form-policies');
        Route::put('/form-policies', [OnlineAdmissionController::class, 'updateFormPolicies'])->name('online-admissions.form-policies.update');
        Route::get('/{admission}', [OnlineAdmissionController::class, 'show'])
            ->whereNumber('admission')
            ->name('online-admissions.show');
        Route::post('/{admission}/approve', [OnlineAdmissionController::class, 'approve'])
            ->whereNumber('admission')
            ->name('online-admissions.approve');
        Route::post('/{admission}/reject', [OnlineAdmissionController::class, 'reject'])
            ->whereNumber('admission')
            ->name('online-admissions.reject');
        Route::post('/{admission}/waitlist', [OnlineAdmissionController::class, 'addToWaitlist'])
            ->whereNumber('admission')
            ->name('online-admissions.waitlist');
        Route::post('/{admission}/transfer', [OnlineAdmissionController::class, 'transferFromWaitlist'])
            ->whereNumber('admission')
            ->name('online-admissions.transfer');
        Route::put('/{admission}/status', [OnlineAdmissionController::class, 'updateStatus'])
            ->whereNumber('admission')
            ->name('online-admissions.update-status');
        Route::post('/{admission}/interview', [OnlineAdmissionController::class, 'recordInterview'])
            ->whereNumber('admission')
            ->name('online-admissions.interview');
        Route::post('/{admission}/interview-fee', [OnlineAdmissionController::class, 'allocateInterviewFee'])
            ->whereNumber('admission')
            ->name('online-admissions.interview-fee');
        Route::get('/{admission}/interview-receipt', [OnlineAdmissionController::class, 'downloadInterviewReceipt'])
            ->whereNumber('admission')
            ->name('online-admissions.interview-receipt');
        Route::get('/{admission}/admission-form', [OnlineAdmissionController::class, 'editAdmissionForm'])
            ->whereNumber('admission')
            ->name('online-admissions.admission-form');
        Route::put('/{admission}/admission-form', [OnlineAdmissionController::class, 'updateAdmissionForm'])
            ->whereNumber('admission')
            ->name('online-admissions.admission-form.update');
        Route::get('/{admission}/admission-form/print', [OnlineAdmissionController::class, 'printAdmissionForm'])
            ->whereNumber('admission')
            ->name('online-admissions.admission-form.print');
        Route::post('/{admission}/documents', [OnlineAdmissionController::class, 'uploadDocument'])
            ->whereNumber('admission')
            ->name('online-admissions.documents');
        Route::delete('/{admission}', [OnlineAdmissionController::class, 'destroy'])
            ->whereNumber('admission')
            ->name('online-admissions.destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Communication
    |----------------------------------------------------------------------
    */
    Route::prefix('communication')->middleware('role:Super Admin|Admin|Secretary')->group(function () {
        // Senders
        Route::get('compose', [CommunicationController::class, 'compose'])->name('communication.compose');
        Route::get('send-email', [CommunicationController::class, 'createEmail'])->name('communication.send.email');
        Route::post('send-email',[CommunicationController::class, 'sendEmail'])->name('communication.send.email.submit');

        // Bulk send progress (separate paths to avoid routing conflicts)
        Route::get('bulk-sms-progress', [CommunicationController::class, 'smsProgress'])->name('communication.send.sms.progress');
        Route::get('bulk-email-progress', [CommunicationController::class, 'emailProgress'])->name('communication.send.email.progress');
        Route::get('bulk-progress-data', [CommunicationController::class, 'bulkProgressData'])->name('communication.bulk-progress.data');
        Route::get('send-sms',   [CommunicationController::class, 'createSMS'])->name('communication.send.sms');
        Route::post('send-sms',  [CommunicationController::class, 'sendSMS'])->name('communication.send.sms.submit');
        Route::get('send-whatsapp', [CommunicationController::class, 'createWhatsApp'])->name('communication.send.whatsapp');
        Route::post('send-whatsapp', [CommunicationController::class, 'sendWhatsApp'])->name('communication.send.whatsapp.submit');
        Route::get('send-whatsapp/progress', [CommunicationController::class, 'whatsappProgress'])->name('communication.send.whatsapp.progress');
        Route::post('send-whatsapp/retry', [CommunicationController::class, 'retryFailedWhatsApp'])->name('communication.send.whatsapp.retry');
        
        Route::post('preview', [CommunicationController::class, 'preview'])->name('communication.preview');
        Route::post('send-document', [CommunicationDocumentController::class, 'send'])->name('communication.send.document');

        // Printed notes (letterhead + placeholders, open in new window to print)
        Route::get('notes', [CommunicationNoteController::class, 'create'])->name('communication.notes.create');
        Route::post('notes/print', [CommunicationNoteController::class, 'printNotes'])->name('communication.notes.print');
        Route::get('whatsapp-sessions', [WasenderSessionController::class, 'index'])->name('communication.wasender.sessions');
        Route::post('whatsapp-sessions', [WasenderSessionController::class, 'store'])->name('communication.wasender.sessions.store');
        Route::post('whatsapp-sessions/{id}/connect', [WasenderSessionController::class, 'connect'])->name('communication.wasender.sessions.connect');
        Route::post('whatsapp-sessions/{id}/restart', [WasenderSessionController::class, 'restart'])->name('communication.wasender.sessions.restart');
        Route::put('whatsapp-sessions/{id}/settings', [WasenderSessionController::class, 'updateSettings'])->name('communication.wasender.sessions.update-settings');
        Route::delete('whatsapp-sessions/{id}', [WasenderSessionController::class, 'destroy'])->name('communication.wasender.sessions.destroy');

        // Delivery reports index (discoverable from nav) + single report view
        Route::get('delivery-reports', [CommunicationController::class, 'deliveryReportsIndex'])->name('communication.delivery-reports.index');
        Route::get('delivery-report/{reportId}', [CommunicationController::class, 'deliveryReport'])->name('communication.delivery-report');

        // HostPinnacle SMS DLR upload & reconciliation
        Route::get('sms-dlr', [CommunicationController::class, 'smsDlrUpload'])->name('communication.sms-dlr');
        Route::post('sms-dlr', [CommunicationController::class, 'smsDlrProcess'])->name('communication.sms-dlr.process');

        // Logs & Conversations (track bulk campaigns and delivery status)
        Route::get('logs',           [CommunicationController::class, 'logs'])->name('communication.logs');
        Route::get('logs/scheduled', [CommunicationController::class, 'logsScheduled'])->name('communication.logs.scheduled');
        Route::get('conversations',  [CommunicationController::class, 'conversations'])->name('communication.conversations');
        Route::get('app-adoption', [\App\Http\Controllers\AppOpsController::class, 'adoption'])->name('communication.app-adoption');
        Route::get('app-issues', [\App\Http\Controllers\AppOpsController::class, 'issues'])->name('communication.app-issues');

        // Queues & pause/resume
        Route::get('queues', [CommunicationController::class, 'queues'])->name('communication.queues');
        Route::post('queues/resume', [CommunicationController::class, 'resumePausedCommunications'])->name('communication.resume');

        // Pending Jobs
        Route::get('pending-jobs', [CommunicationController::class, 'pendingJobs'])->name('communication.pending-jobs');
        Route::get('pending-jobs/{communicationJob}', [CommunicationController::class, 'showCommunicationJob'])->name('communication.pending-jobs.show');
        Route::post('pending-jobs/{communicationJob}/pause', [CommunicationController::class, 'pauseCommunicationJob'])->name('communication.pending-jobs.pause');
        Route::post('pending-jobs/{communicationJob}/resume', [CommunicationController::class, 'resumeCommunicationJob'])->name('communication.pending-jobs.resume-job');
        Route::post('pending-jobs/{id}/cancel', [CommunicationController::class, 'cancelJob'])->name('communication.pending-jobs.cancel');
        Route::post('pending-jobs/{id}/send-immediately', [CommunicationController::class, 'sendJobImmediately'])->name('communication.pending-jobs.send-immediately');

        // Parent notification preferences (exclude one parent from automated school comms)
        Route::get('parent-notification-blocks', [ParentNotificationBlockController::class, 'index'])->name('communication.parent-notification-blocks.index');
        Route::get('parent-notification-blocks/create', [ParentNotificationBlockController::class, 'create'])->name('communication.parent-notification-blocks.create');
        Route::post('parent-notification-blocks', [ParentNotificationBlockController::class, 'store'])->name('communication.parent-notification-blocks.store');
        Route::get('parent-notification-blocks/{parentInfo}/edit', [ParentNotificationBlockController::class, 'edit'])->name('communication.parent-notification-blocks.edit');
        Route::put('parent-notification-blocks/{parentInfo}', [ParentNotificationBlockController::class, 'update'])->name('communication.parent-notification-blocks.update');

        // Announcements
        Route::resource('announcements', CommunicationAnnouncementController::class)->except(['show']);

        // Templates
        Route::get('fee-reminder-automation', [\App\Http\Controllers\FeeReminderAutomationController::class, 'edit'])->name('communication.fee-reminder-automation.edit');
        Route::put('fee-reminder-automation', [\App\Http\Controllers\FeeReminderAutomationController::class, 'update'])->name('communication.fee-reminder-automation.update');

        Route::resource('communication-templates', CommunicationTemplateController::class)
            ->parameters(['communication-templates' => 'communication_template'])
            ->except(['show']);

    });

    /*
    |----------------------------------------------------------------------
    | Finance
    |----------------------------------------------------------------------
    */
    Route::prefix('finance')->name('finance.')->middleware('role:Super Admin|Admin|Secretary|Accountant|Finance Officer|Director|Senior Teacher|Deputy Senior Teacher')->group(function () {
        Route::get('fee-balances', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'index'])->name('fee-balances.index');
        Route::post('fee-balances/batch-tasks', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'batchUpdateTasks'])->name('fee-balances.batch-tasks');
        Route::post('fee-balances/{student}/fiscal-task', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'updateFiscalTask'])->name('fee-balances.fiscal-task');
        Route::post('fee-balances/family/{family}/fiscal-task', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'updateFamilyFiscalTask'])->name('fee-balances.family-fiscal-task');
        Route::get('fee-balances/export', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'export'])->name('fee-balances.export');
        Route::get('fee-balances/export-pdf', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'exportPdf'])
            ->middleware('long_pdf_export')
            ->name('fee-balances.export-pdf');
        Route::get('fee-balances/print', [\App\Http\Controllers\Finance\FeeBalanceController::class, 'printPdf'])
            ->middleware('long_pdf_export')
            ->name('fee-balances.print');
    });

    Route::prefix('finance')->name('finance.')->middleware('role:Super Admin|Admin|Secretary|Accountant|Finance Officer|Director')->group(function () {

        // Voteheads
        Route::resource('voteheads', VoteheadController::class)->except(['show']);
        Route::get('voteheads/import', [VoteheadController::class, 'import'])->name('voteheads.import');
        Route::post('voteheads/import', [VoteheadController::class, 'processImport'])->name('voteheads.process-import');
        Route::get('voteheads/template/download', [VoteheadController::class, 'downloadTemplate'])->name('voteheads.download-template');

        Route::get('extra-income', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'index'])->name('extra-income.index');
        Route::get('extra-income/create', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'create'])->name('extra-income.create');
        Route::post('extra-income', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'store'])->name('extra-income.store');
        Route::get('extra-income/{extraIncome}', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'show'])->name('extra-income.show');
        Route::get('extra-income/{extraIncome}/edit', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'edit'])->name('extra-income.edit');
        Route::put('extra-income/{extraIncome}', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'update'])->name('extra-income.update');
        Route::delete('extra-income/{extraIncome}', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'destroy'])->name('extra-income.destroy');
        Route::post('extra-income/{extraIncome}/charge', [\App\Http\Controllers\Finance\ExtraIncomeController::class, 'charge'])->name('extra-income.charge');

        // Fee Structures
        Route::get('fee-structures/manage',   [FeeStructureController::class, 'manage'])->name('fee-structures.manage');
        Route::post('fee-structures/manage',  [FeeStructureController::class, 'save'])->name('fee-structures.save');
        Route::post('fee-structures/replicate',[FeeStructureController::class, 'replicateTo'])->name('fee-structures.replicate');
        Route::post('fee-structures/replicate-terms',[FeeStructureController::class, 'replicateTerms'])->name('fee-structures.replicate-terms');
        Route::get('fee-structures/import', [FeeStructureController::class, 'import'])->name('fee-structures.import');
        Route::post('fee-structures/import', [FeeStructureController::class, 'processImport'])->name('fee-structures.process-import');
        Route::get('fee-structures/template/download', [FeeStructureController::class, 'downloadTemplate'])->name('fee-structures.download-template');

        // Financial notes (student / family)
        Route::get('financial-notes', [\App\Http\Controllers\Finance\FinancialNoteController::class, 'index'])->name('financial-notes.index');
        Route::post('financial-notes', [\App\Http\Controllers\Finance\FinancialNoteController::class, 'store'])->name('financial-notes.store');
        Route::put('financial-notes/{financialNote}', [\App\Http\Controllers\Finance\FinancialNoteController::class, 'update'])->name('financial-notes.update');
        Route::delete('financial-notes/{financialNote}', [\App\Http\Controllers\Finance\FinancialNoteController::class, 'destroy'])->name('financial-notes.destroy');

        // Legacy finance imports (PDF → staging)
        Route::get('legacy-imports', [LegacyFinanceImportController::class, 'index'])->name('legacy-imports.index');
        Route::post('legacy-imports', [LegacyFinanceImportController::class, 'store'])->name('legacy-imports.store');
        Route::get('legacy-imports/{batch}', [LegacyFinanceImportController::class, 'show'])->name('legacy-imports.show');
        Route::get('legacy-imports/{batch}/edit-history', [LegacyFinanceImportController::class, 'editHistory'])->name('legacy-imports.edit-history');
        Route::post('legacy-imports/edit-history/{editHistory}/revert', [LegacyFinanceImportController::class, 'revertEdit'])->name('legacy-imports.edit-history.revert');
        Route::get('legacy-imports/student-search', [LegacyFinanceImportController::class, 'searchStudent'])->name('legacy-imports.student-search');
        Route::post('legacy-imports/{batch}/rerun', [LegacyFinanceImportController::class, 'rerun'])->name('legacy-imports.rerun');
        Route::delete('legacy-imports/{batch}', [LegacyFinanceImportController::class, 'destroy'])->name('legacy-imports.destroy');
        Route::put('legacy-imports/lines/{line}', [LegacyFinanceImportController::class, 'updateLine'])->name('legacy-imports.lines.update');

        // Invoices
        Route::prefix('invoices')->name('invoices.')->group(function () {
            Route::get('/',               [InvoiceController::class, 'index'])->name('index');
            Route::get('/create',         fn () => redirect()->route('finance.invoices.index'))->name('create');
            Route::post('/generate',      [InvoiceController::class, 'generate'])->name('generate');
            Route::get('/export-csv',     [InvoiceController::class, 'exportCsv'])->name('export_csv');
            Route::post('/carry-forward-prior-term', [InvoiceController::class, 'carryForwardPriorTermBalances'])->name('carry_forward_prior_term');
            Route::post('/bulk-delete',   [InvoiceController::class, 'bulkDelete'])->name('bulk_delete');

            // Literal paths must be registered BEFORE /{invoice} or "print", "import", etc. match as invoice IDs (404).
            Route::get('/print', [InvoiceController::class, 'printBulk'])
                ->middleware('long_pdf_export')
                ->name('print');
            Route::get('/import', [InvoiceController::class, 'importForm'])->name('import.form');
            Route::post('/import',[InvoiceController::class, 'import'])->name('import');
            Route::get('/adjustments/import', [InvoiceAdjustmentController::class, 'importForm'])->name('adjustments.import.form');
            Route::post('/adjustments/import',[InvoiceAdjustmentController::class, 'import'])->name('adjustments.import');
            Route::get('/publish', [InvoicePublishController::class, 'index'])->name('publish');
            Route::post('/publish', [InvoicePublishController::class, 'publish'])->name('publish.submit');

            Route::get('/{invoice}',      [InvoiceController::class, 'show'])->name('show');
            Route::post('/{invoice}/send-payment-link', [InvoiceController::class, 'sendPaymentLink'])->name('send-payment-link');
            Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])->name('edit');
            Route::put('/{invoice}',      [InvoiceController::class, 'update'])->name('update');
            Route::post('/reverse/{invoice}', [InvoiceController::class, 'reverse'])->name('reverse');
            Route::get('/{invoice}/print',  [InvoiceController::class, 'printSingle'])->name('print_single');
        });

        // Optional Fees
        Route::prefix('optional-fees')->name('optional_fees.')->group(function () {
            Route::get('/',               [OptionalFeeController::class, 'index'])->name('index');
            Route::get('/class',          [OptionalFeeController::class, 'classView'])->name('class_view');
            Route::post('/class/save',    [OptionalFeeController::class, 'saveClassBilling'])->name('save_class');
            Route::get('/student',        [OptionalFeeController::class, 'studentView'])->name('student_view');
            Route::post('/student/save',  [OptionalFeeController::class, 'saveStudentBilling'])->name('save_student');
            Route::post('/duplicate',       [OptionalFeeController::class, 'duplicate'])->name('duplicate');
            Route::post('/duplicate/preview', [OptionalFeeController::class, 'duplicatePreview'])->name('duplicate.preview');
            Route::post('/duplicate/commit',  [OptionalFeeController::class, 'duplicateCommit'])->name('duplicate.commit');
        });
        Route::post('optional-fees/import/preview', [\App\Http\Controllers\Finance\OptionalFeeImportController::class, 'importPreview'])->name('optional-fees.import.preview');
        Route::post('optional-fees/import/commit', [\App\Http\Controllers\Finance\OptionalFeeImportController::class, 'importCommit'])->name('optional-fees.import.commit');
        Route::get('optional-fees/import/history', [\App\Http\Controllers\Finance\OptionalFeeImportController::class, 'importHistory'])->name('optional-fees.import-history');
        Route::get('optional-fees/import/{import}', [\App\Http\Controllers\Finance\OptionalFeeImportController::class, 'showImport'])->name('optional-fees.import-details');
        Route::post('optional-fees/import/{import}/reverse', [\App\Http\Controllers\Finance\OptionalFeeImportController::class, 'reverse'])->name('optional-fees.import.reverse');
        Route::get('optional-fees/import/template', [\App\Http\Controllers\Finance\OptionalFeeImportController::class, 'template'])->name('optional-fees.import.template');

        // Transport Fees
        Route::get('transport-fees', [TransportFeeController::class, 'index'])->name('transport-fees.index');
        Route::post('transport-fees/bulk-update', [TransportFeeController::class, 'bulkUpdate'])->name('transport-fees.bulk-update');
        Route::post('transport-fees/recalculate', [TransportFeeController::class, 'recalculate'])->name('transport-fees.recalculate');
        Route::post('transport-fees/flat-rate', [TransportFeeController::class, 'flatRate'])->name('transport-fees.flat-rate');
        Route::post('transport-fees/duplicate', [TransportFeeController::class, 'duplicate'])->name('transport-fees.duplicate');
        Route::post('transport-fees/duplicate/preview', [TransportFeeController::class, 'duplicatePreview'])->name('transport-fees.duplicate.preview');
        Route::post('transport-fees/duplicate/commit', [TransportFeeController::class, 'duplicateCommit'])->name('transport-fees.duplicate.commit');
        Route::get('transport-fees/import', [TransportFeeController::class, 'importView'])->name('transport-fees.import');
        Route::post('transport-fees/import/preview', [TransportFeeController::class, 'importPreview'])->name('transport-fees.import.preview');
        Route::post('transport-fees/import/commit', [TransportFeeController::class, 'importCommit'])->name('transport-fees.import.commit');
        Route::get('transport-fees/import/history', [TransportFeeController::class, 'importHistory'])->name('transport-fees.import-history');
        Route::get('transport-fees/import/{import}', [TransportFeeController::class, 'showImport'])->name('transport-fees.import-details');
        Route::post('transport-fees/import/{import}/reverse', [TransportFeeController::class, 'reverseImport'])->name('transport-fees.import.reverse');
        Route::get('transport-fees/template', [TransportFeeController::class, 'template'])->name('transport-fees.template');

        // Payments
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
        Route::get('payments/bulk-print', [PaymentController::class, 'bulkPrintReceipts'])->name('payments.bulk-print');
        Route::get('payments/student/{student}/info', [PaymentController::class, 'getStudentBalanceAndSiblings'])->name('payments.student-info');
        Route::get('payments/failed-communications', [PaymentController::class, 'failedCommunications'])->name('payments.failed-communications');
        Route::post('payments/bulk-allocate-unallocated', [PaymentController::class, 'bulkAllocateUnallocated'])->middleware('throttle:10,1')->name('payments.bulk-allocate-unallocated');
        Route::post('payments/bulk-send-preview', [PaymentController::class, 'bulkSendPreview'])->middleware('throttle:10,1')->name('payments.bulk-send-preview');
        Route::post('payments/bulk-send', [PaymentController::class, 'bulkSend'])->middleware('throttle:5,1')->name('payments.bulk-send');
        Route::get('payments/bulk-send-tracking', [PaymentController::class, 'bulkSendTracking'])->name('payments.bulk-send-tracking');
        Route::get('payments/bulk-send-progress-check', [PaymentController::class, 'bulkSendProgressCheck'])->name('payments.bulk-send-progress-check');
        Route::post('payments/store', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('payments/receipt/{payment}', [PaymentController::class, 'printReceipt'])->name('payments.receipt');
        Route::get('payments/receipt/{payment}/view', [PaymentController::class, 'viewReceipt'])->name('payments.receipt.view');
        Route::get('payments/receipt/{payment}/pdf', [PaymentController::class, 'downloadReceiptPdf'])->name('payments.receipt.pdf');
        Route::post('payments/communications/{communicationLog}/resend', [PaymentController::class, 'resendCommunication'])->name('payments.communications.resend');
        Route::post('payments/communications/resend-multiple', [PaymentController::class, 'resendMultipleCommunications'])->name('payments.communications.resend-multiple');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('payments/{payment}/history', [PaymentController::class, 'history'])->name('payments.history');
        Route::post('payments/{payment}/allocate', [PaymentController::class, 'allocate'])->name('payments.allocate');
        Route::put('payments/{payment}/update-shared-allocations', [PaymentController::class, 'updateSharedAllocations'])->name('payments.update-shared-allocations');
        Route::delete('payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
        Route::post('payments/{payment}/transfer', [PaymentController::class, 'transfer'])->name('payments.transfer');

        // Expense Management
        Route::get('expenses/reports', [\App\Http\Controllers\Finance\ExpenseReportController::class, 'index'])->name('expenses.reports.index');
        Route::get('expenses/reports/export-csv', [\App\Http\Controllers\Finance\ExpenseReportController::class, 'exportCsv'])->name('expenses.reports.export-csv');
        Route::get('expenses/reports/export-pdf', [\App\Http\Controllers\Finance\ExpenseReportController::class, 'exportPdf'])
            ->middleware('long_pdf_export')
            ->name('expenses.reports.export-pdf');
        Route::post('expenses/bulk-update', [\App\Http\Controllers\Finance\ExpenseController::class, 'bulkUpdate'])->name('expenses.bulk-update');
        Route::get('expenses/cash-book-export', [\App\Http\Controllers\Finance\ExpenseController::class, 'cashBookExport'])->name('expenses.cash-book-export');
        Route::resource('expenses', \App\Http\Controllers\Finance\ExpenseController::class);
        Route::post('expenses/{expense}/submit', [\App\Http\Controllers\Finance\ExpenseController::class, 'submit'])->name('expenses.submit');
        Route::post('expenses/{expense}/quick-update', [\App\Http\Controllers\Finance\ExpenseController::class, 'quickUpdate'])->name('expenses.quick-update');
        Route::post('expenses/{expense}/approvals', [\App\Http\Controllers\Finance\ExpenseApprovalController::class, 'store'])->name('expenses.approvals.store');

        Route::get('payment-vouchers', [\App\Http\Controllers\Finance\PaymentVoucherController::class, 'index'])->name('payment-vouchers.index');
        Route::post('payment-vouchers', [\App\Http\Controllers\Finance\PaymentVoucherController::class, 'store'])->name('payment-vouchers.store');
        Route::get('payment-vouchers/{paymentVoucher}', [\App\Http\Controllers\Finance\PaymentVoucherController::class, 'show'])->name('payment-vouchers.show');
        Route::post('payment-vouchers/{paymentVoucher}/pay', [\App\Http\Controllers\Finance\PaymentVoucherController::class, 'pay'])->name('payment-vouchers.pay');

        Route::get('expense-categories', [\App\Http\Controllers\Finance\ExpenseCategoryController::class, 'index'])->name('expense-categories.index');
        Route::post('expense-categories', [\App\Http\Controllers\Finance\ExpenseCategoryController::class, 'store'])->name('expense-categories.store');
        Route::put('expense-categories/{expenseCategory}', [\App\Http\Controllers\Finance\ExpenseCategoryController::class, 'update'])->name('expense-categories.update');
        Route::delete('expense-categories/{expenseCategory}', [\App\Http\Controllers\Finance\ExpenseCategoryController::class, 'destroy'])->name('expense-categories.destroy');

        // Accounting (chart of accounts, journals, petty cash)
        Route::get('chart-of-accounts', [\App\Http\Controllers\Finance\ChartOfAccountController::class, 'index'])->name('chart-of-accounts.index');
        Route::post('chart-of-accounts', [\App\Http\Controllers\Finance\ChartOfAccountController::class, 'store'])->name('chart-of-accounts.store');
        Route::put('chart-of-accounts/{account}', [\App\Http\Controllers\Finance\ChartOfAccountController::class, 'update'])->name('chart-of-accounts.update');

        Route::get('journal-entries', [\App\Http\Controllers\Finance\JournalEntryController::class, 'index'])->name('journal-entries.index');
        Route::get('journal-entries/create', [\App\Http\Controllers\Finance\JournalEntryController::class, 'create'])->name('journal-entries.create');
        Route::post('journal-entries', [\App\Http\Controllers\Finance\JournalEntryController::class, 'store'])->name('journal-entries.store');
        Route::get('journal-entries/{journalEntry}', [\App\Http\Controllers\Finance\JournalEntryController::class, 'show'])->name('journal-entries.show');

        Route::get('accounting-reports/trial-balance', [\App\Http\Controllers\Finance\AccountingReportController::class, 'trialBalance'])->name('accounting-reports.trial-balance');
        Route::get('accounting-reports/profit-and-loss', [\App\Http\Controllers\Finance\AccountingReportController::class, 'profitAndLoss'])->name('accounting-reports.profit-and-loss');
        Route::get('accounting-reports/profit-loss-reconciliation', [\App\Http\Controllers\Finance\AccountingReportController::class, 'profitLossReconciliation'])->name('accounting-reports.profit-loss-reconciliation');
        Route::get('accounting-reports/balance-sheet', [\App\Http\Controllers\Finance\AccountingReportController::class, 'balanceSheet'])->name('accounting-reports.balance-sheet');

        Route::get('fiscal-periods', [\App\Http\Controllers\Finance\FiscalPeriodController::class, 'index'])->name('fiscal-periods.index');
        Route::post('fiscal-periods', [\App\Http\Controllers\Finance\FiscalPeriodController::class, 'store'])->name('fiscal-periods.store');
        Route::post('fiscal-periods/{fiscalPeriod}/close', [\App\Http\Controllers\Finance\FiscalPeriodController::class, 'close'])->name('fiscal-periods.close');

        Route::get('budgets', [\App\Http\Controllers\Finance\BudgetController::class, 'index'])->name('budgets.index');
        Route::post('budgets', [\App\Http\Controllers\Finance\BudgetController::class, 'store'])->name('budgets.store');
        Route::get('budgets/{budget}', [\App\Http\Controllers\Finance\BudgetController::class, 'show'])->name('budgets.show');
        Route::post('budgets/{budget}/lines', [\App\Http\Controllers\Finance\BudgetController::class, 'storeLine'])->name('budgets.lines.store');

        Route::get('petty-cash-funds', [\App\Http\Controllers\Finance\PettyCashFundController::class, 'index'])->name('petty-cash-funds.index');
        Route::get('petty-cash-funds/create', [\App\Http\Controllers\Finance\PettyCashFundController::class, 'create'])->name('petty-cash-funds.create');
        Route::post('petty-cash-funds', [\App\Http\Controllers\Finance\PettyCashFundController::class, 'store'])->name('petty-cash-funds.store');

        Route::get('petty-cash-vouchers', [\App\Http\Controllers\Finance\PettyCashVoucherController::class, 'index'])->name('petty-cash-vouchers.index');
        Route::get('petty-cash-vouchers/create', [\App\Http\Controllers\Finance\PettyCashVoucherController::class, 'create'])->name('petty-cash-vouchers.create');
        Route::post('petty-cash-vouchers', [\App\Http\Controllers\Finance\PettyCashVoucherController::class, 'store'])->name('petty-cash-vouchers.store');
        Route::get('petty-cash-vouchers/{pettyCashVoucher}', [\App\Http\Controllers\Finance\PettyCashVoucherController::class, 'show'])->name('petty-cash-vouchers.show');
        Route::post('petty-cash-vouchers/{pettyCashVoucher}/approve', [\App\Http\Controllers\Finance\PettyCashVoucherController::class, 'approve'])->name('petty-cash-vouchers.approve');
        Route::post('petty-cash-vouchers/{pettyCashVoucher}/post', [\App\Http\Controllers\Finance\PettyCashVoucherController::class, 'post'])->name('petty-cash-vouchers.post');

        // Combined cross-statement review (group/classify recipients across all statements)
        Route::get('statement-transactions', [\App\Http\Controllers\Finance\StatementTransactionController::class, 'index'])->name('statement-transactions.index');
        Route::post('statement-transactions/groups', [\App\Http\Controllers\Finance\StatementTransactionController::class, 'updateGroup'])->name('statement-transactions.groups.update');
        Route::post('statement-transactions/lines', [\App\Http\Controllers\Finance\StatementTransactionController::class, 'updateLine'])->name('statement-transactions.lines.update');
        Route::post('statement-transactions/bulk-update-groups', [\App\Http\Controllers\Finance\StatementTransactionController::class, 'bulkUpdateGroups'])->name('statement-transactions.bulk-update-groups');
        Route::post('statement-transactions/submit-expenses', [\App\Http\Controllers\Finance\StatementTransactionController::class, 'submitExpenses'])->name('statement-transactions.submit-expenses');

        // Expense statement analyzer (M-Pesa / bank statements for expenditure tracking)
        Route::get('expense-statements', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'index'])->name('expense-statements.index');
        Route::get('expense-statements/create', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'create'])->name('expense-statements.create');
        Route::post('expense-statements', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'store'])->name('expense-statements.store');
        Route::get('expense-statements/{expenseStatement}/parse-progress', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'parseProgress'])->name('expense-statements.parse-progress');
        Route::get('expense-statements/{expenseStatement}/document', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'document'])->name('expense-statements.document');
        Route::post('expense-statements/{expenseStatement}/security-code', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'saveSecurityCode'])->name('expense-statements.security-code');
        Route::post('expense-statements/{expenseStatement}/document', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'attachDocument'])->name('expense-statements.document.attach');
        Route::get('expense-statements/{expenseStatement}/document/view', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'viewDocument'])->name('expense-statements.document.view');
        Route::get('expense-statements/{expenseStatement}/document/download', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'downloadDocument'])->name('expense-statements.document.download');
        Route::get('expense-statements/{expenseStatement}', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'show'])->name('expense-statements.show');
        Route::post('expense-statements/{expenseStatement}/groups', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'updateGroup'])->name('expense-statements.groups.update');
        Route::post('expense-statements/{expenseStatement}/lines', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'updateLine'])->name('expense-statements.lines.update');
        Route::post('expense-statements/{expenseStatement}/bulk-update-groups', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'bulkUpdateGroups'])->name('expense-statements.bulk-update-groups');
        Route::post('expense-statements/{expenseStatement}/submit-expenses', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'submitExpenses'])->name('expense-statements.submit-expenses');
        Route::post('expense-statements/{expenseStatement}/reject-expense', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'rejectExpense'])->name('expense-statements.reject-expense');
        Route::post('expense-statements/{expenseStatement}/reverse-expense', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'reverseExpense'])->name('expense-statements.reverse-expense');
        Route::post('expense-statements/{expenseStatement}/edit-expense', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'editExpense'])->name('expense-statements.edit-expense');
        Route::post('expense-statements/{expenseStatement}/approve-expenses', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'approveExpenses'])->name('expense-statements.approve-expenses');
        Route::delete('expense-statements/{expenseStatement}', [\App\Http\Controllers\Finance\ExpenseStatementController::class, 'destroy'])->name('expense-statements.destroy');

        Route::resource('vendors', \App\Http\Controllers\Finance\VendorController::class)->except(['show', 'destroy']);
        
        // Bank Accounts
        Route::resource('bank-accounts', BankAccountController::class)->parameters(['bank-accounts' => 'bankAccount']);

        // Payment Settings hub (Bank Accounts | Payment Methods | Legacy Imports)
        Route::get('payment-settings', [\App\Http\Controllers\Finance\PaymentSettingsController::class, 'index'])->name('payment-settings.index');
        Route::get('accounts-methods', function () {
            return redirect()->route('finance.payment-settings.index');
        })->name('accounts-methods.index');
        
        // Payment Methods
        Route::resource('payment-methods', PaymentMethodController::class)->parameters(['payment-methods' => 'paymentMethod']);
        
        // Transaction Fixes Audit
        Route::prefix('transaction-fixes')->name('transaction-fixes.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Finance\TransactionFixAuditController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Finance\TransactionFixAuditController::class, 'export'])->name('export');
            Route::get('/{audit}', [\App\Http\Controllers\Finance\TransactionFixAuditController::class, 'show'])->name('show');
            Route::post('/{audit}/reverse', [\App\Http\Controllers\Finance\TransactionFixAuditController::class, 'reverse'])->name('reverse');
            Route::post('/bulk-reverse', [\App\Http\Controllers\Finance\TransactionFixAuditController::class, 'bulkReverse'])->name('bulk-reverse');
        });

        // Bank Statements
        Route::prefix('bank-statements')->name('bank-statements.')->group(function () {
            Route::get('/statements', [\App\Http\Controllers\Finance\BankStatementController::class, 'statements'])->name('statements');
            Route::get('/', [\App\Http\Controllers\Finance\BankStatementController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Finance\BankStatementController::class, 'create'])->name('create');
            Route::post('/force-reparse-statement', [\App\Http\Controllers\Finance\BankStatementController::class, 'forceReparseStatement'])->name('force-reparse-statement');
            Route::get('/search-payments-for-link', [\App\Http\Controllers\Finance\BankStatementController::class, 'searchPaymentsForLink'])->name('search-payments-for-link');
            Route::get('/student/{student}/balance', [\App\Http\Controllers\Finance\BankStatementController::class, 'getStudentBalance'])->name('student-balance');
            Route::post('/', [\App\Http\Controllers\Finance\BankStatementController::class, 'store'])->name('store');
            Route::get('/{bankStatement}', [\App\Http\Controllers\Finance\BankStatementController::class, 'show'])->name('show');
            Route::get('/{bankStatement}/history', [\App\Http\Controllers\Finance\BankStatementController::class, 'history'])->name('history');
            Route::get('/{bankStatement}/edit', [\App\Http\Controllers\Finance\BankStatementController::class, 'edit'])->name('edit');
            Route::put('/{bankStatement}', [\App\Http\Controllers\Finance\BankStatementController::class, 'update'])->name('update');
            Route::delete('/{bankStatement}', [\App\Http\Controllers\Finance\BankStatementController::class, 'destroy'])->name('destroy');
            Route::get('/{bankStatement}/confirm', function ($bankStatement) {
                return redirect()->route('finance.bank-statements.show', $bankStatement);
            })->name('confirm.get');
            Route::post('/{bankStatement}/confirm', [\App\Http\Controllers\Finance\BankStatementController::class, 'confirm'])->name('confirm');
            Route::post('/{bankStatement}/create-payment', [\App\Http\Controllers\Finance\BankStatementController::class, 'createPayment'])->name('create-payment');
            Route::post('/{bankStatement}/split-transaction', [\App\Http\Controllers\Finance\BankStatementController::class, 'splitTransaction'])->name('split-transaction');
            Route::post('/{bankStatement}/reject', [\App\Http\Controllers\Finance\BankStatementController::class, 'reject'])->name('reject');
            Route::post('/{bankStatement}/resolve-conflict/reverse', [\App\Http\Controllers\Finance\BankStatementController::class, 'resolveConflictReverse'])->name('resolve-conflict.reverse');
            Route::post('/{bankStatement}/resolve-conflict/keep', [\App\Http\Controllers\Finance\BankStatementController::class, 'resolveConflictKeep'])->name('resolve-conflict.keep');
            Route::post('/{bankStatement}/resolve-conflict/create-new', [\App\Http\Controllers\Finance\BankStatementController::class, 'resolveConflictCreateNew'])->name('resolve-conflict.create-new');
            Route::post('/{bankStatement}/share', [\App\Http\Controllers\Finance\BankStatementController::class, 'share'])->name('share');
            Route::put('/{bankStatement}/update-allocations', [\App\Http\Controllers\Finance\BankStatementController::class, 'updateAllocations'])->name('update-allocations');
            Route::get('/{bankStatement}/view-pdf', [\App\Http\Controllers\Finance\BankStatementController::class, 'viewPdf'])->name('view-pdf');
            Route::get('/{bankStatement}/serve-pdf', [\App\Http\Controllers\Finance\BankStatementController::class, 'servePdf'])->name('serve-pdf');
            Route::get('/{bankStatement}/download-pdf', [\App\Http\Controllers\Finance\BankStatementController::class, 'downloadPdf'])->name('download-pdf');
            Route::post('/bulk-confirm', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkConfirm'])->middleware('throttle:10,1')->name('bulk-confirm');
            Route::post('/bulk-confirm-and-create', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkConfirmAndCreatePayments'])->middleware('throttle:10,1')->name('bulk-confirm-and-create');
            Route::post('/bulk-archive', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkArchive'])->middleware('throttle:10,1')->name('bulk-archive');
            Route::post('/auto-assign', [\App\Http\Controllers\Finance\BankStatementController::class, 'autoAssign'])->middleware('throttle:5,1')->name('auto-assign');
            Route::post('/{bankStatement}/reparse', [\App\Http\Controllers\Finance\BankStatementController::class, 'reparse'])->name('reparse');
            Route::post('/{bankStatement}/archive', [\App\Http\Controllers\Finance\BankStatementController::class, 'archive'])->name('archive');
            Route::post('/{bankStatement}/unarchive', [\App\Http\Controllers\Finance\BankStatementController::class, 'unarchive'])->name('unarchive');
            Route::post('/allocate-unallocated-payments', [\App\Http\Controllers\Finance\BankStatementController::class, 'allocateUnallocatedPayments'])->name('allocate-unallocated-payments');
            // Swimming transaction reclassification
            Route::post('/bulk-mark-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkMarkAsSwimming'])->name('bulk-mark-swimming');
            Route::post('/bulk-transfer-to-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkTransferToSwimming'])->name('bulk-transfer-to-swimming');
            Route::post('/bulk-transfer-from-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkTransferFromSwimming'])->name('bulk-transfer-from-swimming');
            Route::post('/reconcile-payments', [\App\Http\Controllers\Finance\BankStatementController::class, 'reconcilePayments'])->name('reconcile-payments');
            Route::post('/{bankStatement}/unmark-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'unmarkAsSwimming'])->name('unmark-swimming');
            Route::post('/reprocess-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'reprocessSwimmingTransactions'])->name('reprocess-swimming');
            Route::post('/{bankStatement}/allocate-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'allocateSwimmingTransaction'])->name('allocate-swimming');
            Route::post('/{bankStatement}/link-to-existing-payments', [\App\Http\Controllers\Finance\BankStatementController::class, 'linkToExistingPayments'])->name('link-to-existing-payments');
        });
        
        // Document Settings
        Route::get('document-settings', [DocumentSettingsController::class, 'index'])->name('document-settings.index');
        Route::post('document-settings', [DocumentSettingsController::class, 'update'])->name('document-settings.update');
        
        // Student Statements
        Route::get('student-statements', [StudentStatementController::class, 'index'])->name('student-statements.index');
        Route::get('student-statements/family/{family}', [StudentStatementController::class, 'showFamily'])->name('student-statements.family.show');
        Route::get('student-statements/family/{family}/print', [StudentStatementController::class, 'familyPrint'])->name('student-statements.family.print');
        Route::get('student-statements/family/{family}/export', [StudentStatementController::class, 'familyExport'])->name('student-statements.family.export');
        Route::get('student-statements/{student}', [StudentStatementController::class, 'show'])->name('student-statements.show');
        Route::put('student-statements/{student}/legacy-lines/{line}', [StudentStatementController::class, 'updateLegacyLine'])->name('student-statements.legacy-lines.update');
        Route::post('student-statements/{student}/entries', [StudentStatementController::class, 'storeEntry'])->name('student-statements.entries.store');
        Route::get('student-statements/{student}/print', [StudentStatementController::class, 'print'])->name('student-statements.print');
        Route::get('student-statements/{student}/export', [StudentStatementController::class, 'export'])->name('student-statements.export');

        Route::get('student-credit-debit-notes', [\App\Http\Controllers\Finance\StudentCreditDebitNoteController::class, 'index'])->name('student-credit-debit-notes.index');
        Route::get('student-credit-debit-notes/terms', [\App\Http\Controllers\Finance\StudentCreditDebitNoteController::class, 'terms'])->name('student-credit-debit-notes.terms');
        Route::get('student-credit-debit-notes/export', [\App\Http\Controllers\Finance\StudentCreditDebitNoteController::class, 'exportSchool'])->name('student-credit-debit-notes.export');
        Route::get('student-credit-debit-notes/{student}', [\App\Http\Controllers\Finance\StudentCreditDebitNoteController::class, 'show'])->name('student-credit-debit-notes.show');

        // Sibling balance transfer (when an archived student leaves with arrears)
        Route::post('sibling-balance-transfer', [\App\Http\Controllers\Finance\SiblingBalanceTransferController::class, 'store'])
            ->middleware('role:Super Admin|Admin|Finance Officer|Accountant')
            ->name('sibling-balance-transfer.store');
        
        // Fee Clearance (Cleared / Pending) report
        Route::get('fee-clearance', [\App\Http\Controllers\Finance\FeeClearanceReportController::class, 'index'])->name('fee-clearance.index');
        Route::post('fee-clearance/recompute', [\App\Http\Controllers\Finance\FeeClearanceReportController::class, 'recompute'])->name('fee-clearance.recompute');
        Route::get('fee-clearance/export-pdf', [\App\Http\Controllers\Finance\FeeClearanceReportController::class, 'exportPdfByClass'])
            ->middleware('long_pdf_export')
            ->name('fee-clearance.export-pdf');

        Route::resource('payment-thresholds', PaymentThresholdController::class)
            ->parameters(['payment-thresholds' => 'payment_threshold'])
            ->except(['show']);
        
        // Balance Brought Forward
        Route::get('balance-brought-forward', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'index'])->name('balance-brought-forward.index');
        Route::post('balance-brought-forward/import/preview', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'importPreview'])->name('balance-brought-forward.import.preview');
        Route::post('balance-brought-forward/import/commit', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'importCommit'])->name('balance-brought-forward.import.commit');
        Route::post('balance-brought-forward/import/{import}/reverse', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'reverse'])->name('balance-brought-forward.import.reverse');
        Route::put('balance-brought-forward/{student}', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'update'])->name('balance-brought-forward.update');
        Route::delete('balance-brought-forward/{student}', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'destroy'])->name('balance-brought-forward.destroy');
        Route::post('balance-brought-forward/add', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'add'])->name('balance-brought-forward.add');
        Route::get('balance-brought-forward/import/template', [\App\Http\Controllers\Finance\BalanceBroughtForwardController::class, 'template'])->name('balance-brought-forward.import.template');

        // Fees Comparison Import (compare-only; no commit)
        Route::get('fees-comparison-import', [\App\Http\Controllers\Finance\FeesComparisonImportController::class, 'index'])->name('fees-comparison-import.index');
        Route::post('fees-comparison-import/preview', [\App\Http\Controllers\Finance\FeesComparisonImportController::class, 'preview'])->name('fees-comparison-import.preview');
        Route::get('fees-comparison-import/preview/{preview}', [\App\Http\Controllers\Finance\FeesComparisonImportController::class, 'show'])->name('fees-comparison-import.show');
        Route::get('fees-comparison-import/template', [\App\Http\Controllers\Finance\FeesComparisonImportController::class, 'template'])->name('fees-comparison-import.template');
        
        // Online Payments
        Route::post('payments/initiate-online', [PaymentController::class, 'initiateOnline'])->name('payments.initiate-online');
        Route::get('payment-transactions/{transaction}', [PaymentController::class, 'showTransaction'])->name('payment-transactions.show');
        Route::post('payment-transactions/{transaction}/verify', [PaymentController::class, 'verifyTransaction'])->name('payment-transactions.verify');

        // M-PESA Payments
        Route::prefix('mpesa')->name('mpesa.')->group(function () {
            // Prompt hub (Dashboard | Prompt Parent | Payment Links)
            Route::get('prompt', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'promptHub'])->name('prompt');

            // Legacy entry points → hub tabs
            Route::get('dashboard', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'dashboard'])->name('dashboard');
            
            // Admin-prompted STK Push
            Route::get('prompt-payment', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'promptPaymentForm'])->name('prompt-payment.form');
            Route::post('prompt-payment', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'promptPayment'])->name('prompt-payment');
            
            // Payment Links Management
            Route::get('links', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'listLinks'])->name('links.index');
            Route::get('links/create', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'createLinkForm'])->name('links.create');
            Route::post('links', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'createLink'])->name('links.store');
            Route::get('links/{paymentLink}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'showLink'])->name('link.show');
            Route::post('links/{paymentLink}/cancel', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'cancelLink'])->name('link.cancel');
            Route::post('links/{paymentLink}/send', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'sendLink'])->name('link.send');
            
            // Transaction Management
            Route::get('transactions/{transaction}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'showTransaction'])->name('transaction.show');
            Route::post('transactions/{transaction}/query', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'queryTransaction'])->name('transaction.query');
            
            // Waiting screen for STK Push
            Route::get('waiting/{transaction}', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'waiting'])->name('waiting');
            
            // C2B (Paybill) Transactions Management
            Route::get('c2b/dashboard', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'c2bDashboard'])->name('c2b.dashboard');
            Route::get('c2b/transactions', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'c2bTransactions'])->name('c2b.transactions');
            // Redirect C2B transaction show to unified bank-statements view
            Route::get('c2b/transactions/{id}', function($id) {
                return redirect()->route('finance.bank-statements.show', $id);
            })->name('c2b.transaction.show');
            // Redirect C2B allocation to unified bank-statements show (allocation happens in the unified view)
            Route::post('c2b/transactions/{id}/allocate', function($id) {
                return redirect()->route('finance.bank-statements.show', $id);
            })->name('c2b.allocate');
            Route::post('c2b/register-urls', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'registerC2BUrls'])->name('c2b.register-urls');
        });
        
        // M-PESA API endpoints (for AJAX)
        Route::prefix('api/finance/mpesa')->group(function () {
            Route::get('transaction/{transaction}/status', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'getTransactionStatus'])->name('api.transaction.status');
            Route::post('transaction/{transaction}/cancel', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'cancelTransaction'])->name('api.transaction.cancel');
            Route::get('c2b/latest', [\App\Http\Controllers\Finance\MpesaPaymentController::class, 'getLatestC2BTransactions'])->name('api.c2b.latest');
        });

        // Credit & Debit Notes (manual)
        Route::get('credits/create', [CreditNoteController::class, 'create'])->name('credits.create');
        Route::post('credits/store', [CreditNoteController::class, 'store'])->name('credits.store');
        Route::delete('credit-notes/{creditNote}/reverse', [CreditNoteController::class, 'reverse'])->name('credit-notes.reverse');
        Route::get('debits/create',  [DebitNoteController::class, 'create'])->name('debits.create');
        Route::post('debits/store',  [DebitNoteController::class, 'store'])->name('debits.store');
        Route::delete('debit-notes/{debitNote}/reverse', [DebitNoteController::class, 'reverse'])->name('debit-notes.reverse');
        
        // Credit/Debit Notes Import
        Route::post('credit-debit-notes/import/preview', [\App\Http\Controllers\Finance\CreditDebitNoteImportController::class, 'importPreview'])->name('credit-debit-notes.import.preview');
        Route::post('credit-debit-notes/import/commit', [\App\Http\Controllers\Finance\CreditDebitNoteImportController::class, 'importCommit'])->name('credit-debit-notes.import.commit');
        Route::post('credit-debit-notes/import/{import}/reverse', [\App\Http\Controllers\Finance\CreditDebitNoteImportController::class, 'reverse'])->name('credit-debit-notes.import.reverse');
        Route::get('credit-debit-notes/import/template', [\App\Http\Controllers\Finance\CreditDebitNoteImportController::class, 'template'])->name('credit-debit-notes.import.template');

        // Fee Payment Plans
        Route::get('fee-payment-plans/student-invoices/{student}', [FeePaymentPlanController::class, 'getStudentInvoicesAndSiblings'])->name('fee-payment-plans.student-invoices');
        Route::get('fee-payment-plans/{feePaymentPlan}/print', [FeePaymentPlanController::class, 'printAgreement'])->name('fee-payment-plans.print');
        Route::get('fee-payment-plans/{feePaymentPlan}/download-pdf', [FeePaymentPlanController::class, 'downloadAgreementPdf'])->name('fee-payment-plans.download-pdf');
        Route::resource('fee-payment-plans', FeePaymentPlanController::class)->parameters(['fee-payment-plans' => 'feePaymentPlan']);
        Route::post('fee-payment-plans/{feePaymentPlan}/update-status', [FeePaymentPlanController::class, 'updateStatus'])->name('fee-payment-plans.update-status');

        // Fee Concessions
        Route::resource('fee-concessions', FeeConcessionController::class)->parameters(['fee-concessions' => 'feeConcession']);
        Route::post('fee-concessions/{feeConcession}/approve', [FeeConcessionController::class, 'approve'])->name('fee-concessions.approve');
        Route::post('fee-concessions/{feeConcession}/deactivate', [FeeConcessionController::class, 'deactivate'])->name('fee-concessions.deactivate');

        // Fee Reminders (explicit routes before resource to avoid capture)
        Route::post('fee-reminders/automated/send', [FeeReminderController::class, 'sendAutomatedReminders'])->name('fee-reminders.automated');
        Route::redirect('fee-reminders/automated/send', '/finance/fee-reminders', 302);
        Route::get('fee-reminders/schedule/create', [ScheduledFeeCommunicationController::class, 'create'])->name('fee-reminders.schedule.create');
        Route::post('fee-reminders/schedule', [ScheduledFeeCommunicationController::class, 'store'])->name('fee-reminders.schedule.store');
        Route::get('fee-reminders/schedule', fn () => redirect('/finance/fee-reminders?tab=scheduled', 302))->name('fee-reminders.schedule.index');
        Route::post('fee-reminders/schedule/preview-count', [ScheduledFeeCommunicationController::class, 'previewCount'])->name('fee-reminders.schedule.preview-count');
        Route::post('fee-reminders/schedule/preview-recipients', [ScheduledFeeCommunicationController::class, 'previewRecipients'])->name('fee-reminders.schedule.preview-recipients');
        Route::delete('fee-reminders/schedule/{scheduledFeeCommunication}', [ScheduledFeeCommunicationController::class, 'destroy'])->name('fee-reminders.schedule.destroy');

        Route::resource('fee-reminders', FeeReminderController::class)->parameters(['fee-reminders' => 'feeReminder']);
        Route::post('fee-reminders/{feeReminder}/send', [FeeReminderController::class, 'send'])->name('fee-reminders.send');

        // Accountant Dashboard
        Route::prefix('accountant-dashboard')->name('accountant-dashboard.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Finance\AccountantDashboardController::class, 'index'])->name('index');
            Route::get('settings', [\App\Http\Controllers\Finance\AccountantDashboardController::class, 'settings'])->name('settings');
            Route::post('settings', [\App\Http\Controllers\Finance\AccountantDashboardController::class, 'updateSettings'])->name('settings.update');
            Route::get('students/{student}/history', [\App\Http\Controllers\Finance\AccountantDashboardController::class, 'studentHistory'])->name('student-history');
        });

        // Posting (Pending → Active)
        Route::prefix('posting')->name('posting.')->group(function(){
            Route::get('/',       [PostingController::class, 'index'])->name('index');
            Route::match(['get', 'post'], '/preview',[PostingController::class, 'preview'])->name('preview');
            Route::post('/commit', [PostingController::class, 'commit'])->name('commit');
            Route::get('/{run}',  [PostingController::class, 'show'])->name('show');
            Route::post('/{run}/reverse', [PostingController::class, 'reverse'])->name('reverse');
            Route::post('/{run}/reverse-student', [PostingController::class, 'reverseStudent'])->name('reverse-student');
        });

        // Journals
        Route::prefix('journals')->name('journals.')->group(function(){
            Route::get('/', [JournalController::class, 'index'])->name('index');
            Route::get('/create', [JournalController::class, 'create'])->name('create');
            Route::post('/store', [JournalController::class, 'store'])->name('store');
            Route::get('/get-invoice-voteheads', [JournalController::class, 'getInvoiceVoteheads'])->name('get-invoice-voteheads');
        });
        // Journals (bulk)
        Route::get('journals/bulk',      [JournalController::class, 'bulkForm'])->name('journals.bulk.form');
        Route::post('journals/bulk',     [JournalController::class, 'bulkImport'])->name('journals.bulk.import');
        Route::post('journals/bulk/approve', [JournalController::class, 'bulkApprove'])->name('journals.bulk.approve');
        Route::post('journals/bulk/clear',   [JournalController::class, 'bulkClearPreview'])->name('journals.bulk.clear');
        Route::get('journals/bulk/history', [JournalController::class, 'bulkHistory'])->name('journals.bulk.history');
        Route::get('journals/bulk/history/{import}', [JournalController::class, 'bulkHistoryShow'])->name('journals.bulk.history.show');
        Route::get('journals/template',  [JournalController::class, 'template'])->name('journals.bulk.template');

        // Invoice line editing
        Route::post('invoices/{invoice}/items/{item}/update', [InvoiceController::class,'updateItem'])
            ->name('invoices.items.update');
        Route::get('invoices/{invoice}/history', [InvoiceController::class, 'history'])
            ->name('invoices.history');
        Route::post('invoices/{invoice}/uniform', [InvoiceController::class, 'storeCustomItem'])
            ->name('invoices.uniform.store');
        Route::delete('invoices/{invoice}/uniform', [InvoiceController::class, 'removeLegacyUniformItem'])
            ->name('invoices.uniform.remove');
        Route::post('invoices/{invoice}/custom-items', [InvoiceController::class, 'storeCustomItem'])
            ->name('invoices.custom-items.store');
        Route::delete('invoices/{invoice}/items/{item}/custom', [InvoiceController::class, 'removeCustomItem'])
            ->name('invoices.custom-items.remove');
            
        // Discounts (Fee Concessions)
        Route::get('discounts/replicate', [DiscountController::class, 'replicateForm'])->name('discounts.replicate.form');
        Route::post('discounts/replicate', [DiscountController::class, 'replicate'])->name('discounts.replicate');
        Route::prefix('discounts')->name('discounts.')->group(function () {
            Route::get('/', [DiscountController::class, 'index'])->name('index');
            Route::get('/create', [DiscountController::class, 'create'])->name('create');
            Route::post('/', [DiscountController::class, 'store'])->name('store');
            
            // Templates
            Route::get('/templates', [DiscountController::class, 'templatesIndex'])->name('templates.index');
            
            // Allocation
            Route::get('/allocate', [DiscountController::class, 'allocate'])->name('allocate');
            Route::post('/allocate', [DiscountController::class, 'storeAllocation'])->name('allocate.store');
            
            // Allocations list
            Route::get('/allocations', [DiscountController::class, 'allocationsIndex'])->name('allocations.index');
            
            // Approve/Reject (individual actions)
            Route::post('/approve/{discount}', [DiscountController::class, 'approve'])->name('approve');
            Route::post('/reject/{discount}', [DiscountController::class, 'reject'])->name('reject');
            
            // Bulk sibling allocation
            Route::get('/bulk-allocate-sibling', [DiscountController::class, 'bulkAllocateSiblingForm'])->name('bulk-allocate-sibling');
            Route::post('/bulk-allocate-sibling', [DiscountController::class, 'bulkAllocateSibling'])->name('bulk-allocate-sibling.store');
            
            // Bulk actions
            Route::post('/allocations/bulk-approve', [DiscountController::class, 'bulkApprove'])->name('allocations.bulk-approve');
            Route::post('/allocations/bulk-reject', [DiscountController::class, 'bulkReject'])->name('allocations.bulk-reject');
            
            // Reverse allocation
            Route::delete('/allocations/{allocation}/reverse', [DiscountController::class, 'reverse'])->name('allocations.reverse');
            
            // Apply sibling discount (legacy)
            Route::post('/apply-sibling/{student}', [DiscountController::class, 'applySiblingDiscount'])->name('apply-sibling');
            
            // Show discount (must be last to avoid route conflicts)
            Route::get('/{discount}', [DiscountController::class, 'show'])->name('show');
        });
    });

    /*
    |----------------------------------------------------------------------
    | Exam Analytics
    |----------------------------------------------------------------------
    */
    Route::prefix('academics')->as('academics.')->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Deputy Senior Teacher')->group(function () {
        Route::get('exam-analytics', [ExamAnalyticsController::class, 'index'])->name('exam-analytics.index');
        Route::get('exam-analytics/classroom/{classroom}', [ExamAnalyticsController::class, 'classroomPerformance'])->name('exam-analytics.classroom');

        // Exam Reports & Analysis
        Route::get('exam-reports/class-sheet', [ExamReportsController::class, 'classSheet'])->name('exam-reports.class-sheet');
        Route::get('exam-reports/export/class-sheet.xlsx', [ExamReportsController::class, 'exportClassSheet'])->name('exam-reports.export.class-sheet');
        Route::get('exam-reports/export/class-sheet.pdf', [ExamReportsController::class, 'exportClassSheetPdf'])
            ->middleware('long_pdf_export')
            ->name('exam-reports.export.class-sheet-pdf');
        Route::get('exam-reports/export/term-workbook.xlsx', [ExamReportsController::class, 'exportTermWorkbook'])->name('exam-reports.export.term-workbook');
        Route::get('exam-reports/teacher-performance', [ExamReportsController::class, 'teacherPerformance'])->name('exam-reports.teacher-performance');
        Route::get('exam-reports/export/teacher-performance.xlsx', [ExamReportsController::class, 'exportTeacherPerformance'])->name('exam-reports.export.teacher-performance');
        Route::get('exam-reports/subject-performance', [ExamReportsController::class, 'subjectPerformance'])->name('exam-reports.subject-performance');
        Route::get('exam-reports/student-insights', [ExamReportsController::class, 'studentInsights'])->name('exam-reports.student-insights');

        Route::get('assessments', [\App\Http\Controllers\Academics\AssessmentController::class, 'index'])->name('assessments.index');
        Route::get('assessments/create', [\App\Http\Controllers\Academics\AssessmentController::class, 'create'])->name('assessments.create');
        Route::post('assessments', [\App\Http\Controllers\Academics\AssessmentController::class, 'store'])->name('assessments.store');
    });

    /*
    |----------------------------------------------------------------------
    | Events Calendar
    |----------------------------------------------------------------------
    */
    Route::prefix('events')->name('events.')->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher')->group(function () {
        Route::get('/', [EventCalendarController::class, 'index'])->name('index');
        Route::get('/api', [EventCalendarController::class, 'api'])->name('api');
        Route::get('/create', [EventCalendarController::class, 'create'])->name('create');
        Route::post('/', [EventCalendarController::class, 'store'])->name('store');
        Route::get('/{event}', [EventCalendarController::class, 'show'])->name('show');
        Route::get('/{event}/edit', [EventCalendarController::class, 'edit'])->name('edit');
        Route::put('/{event}', [EventCalendarController::class, 'update'])->name('update');
        Route::delete('/{event}', [EventCalendarController::class, 'destroy'])->name('destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Document Management
    |----------------------------------------------------------------------
    */
    Route::prefix('documents')->name('documents.')->group(function () {
        $documentView = 'role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Deputy Senior Teacher';
        $documentWrite = 'role:Super Admin|Admin|Secretary|Teacher|teacher';

        Route::get('/', [DocumentManagementController::class, 'index'])->middleware($documentView)->name('index');
        Route::get('/create', [DocumentManagementController::class, 'create'])->middleware($documentWrite)->name('create');
        Route::post('/', [DocumentManagementController::class, 'store'])->middleware($documentWrite)->name('store');
        Route::get('/{document}', [DocumentManagementController::class, 'show'])->middleware($documentView)->name('show');
        Route::get('/{document}/download', [DocumentManagementController::class, 'download'])->middleware($documentView)->name('download');
        Route::get('/{document}/preview', [DocumentManagementController::class, 'preview'])->middleware($documentView)->name('preview');
        Route::post('/{document}/email', [DocumentManagementController::class, 'email'])->middleware($documentWrite)->name('email');
        Route::post('/{document}/version', [DocumentManagementController::class, 'updateVersion'])->middleware($documentWrite)->name('version');
        Route::delete('/{document}', [DocumentManagementController::class, 'destroy'])->middleware($documentWrite)->name('destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Document Templates & Generation
    |----------------------------------------------------------------------
    */
    Route::prefix('document-templates')->name('document-templates.')->middleware('role:Super Admin|Admin|Secretary')->group(function () {
        Route::get('/', [\App\Http\Controllers\DocumentTemplateController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\DocumentTemplateController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\DocumentTemplateController::class, 'store'])->name('store');
        Route::get('/{template}', [\App\Http\Controllers\DocumentTemplateController::class, 'show'])->name('show');
        Route::get('/{template}/edit', [\App\Http\Controllers\DocumentTemplateController::class, 'edit'])->name('edit');
        Route::put('/{template}', [\App\Http\Controllers\DocumentTemplateController::class, 'update'])->name('update');
        Route::delete('/{template}', [\App\Http\Controllers\DocumentTemplateController::class, 'destroy'])->name('destroy');
        Route::post('/{template}/preview', [\App\Http\Controllers\DocumentTemplateController::class, 'preview'])->name('preview');
        Route::post('/{template}/generate/student/{student}', [\App\Http\Controllers\DocumentTemplateController::class, 'generateForStudent'])->name('generate.student');
        Route::post('/{template}/generate/staff/{staff}', [\App\Http\Controllers\DocumentTemplateController::class, 'generateForStaff'])->name('generate.staff');
    });

    Route::prefix('generated-documents')->name('generated-documents.')->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher')->group(function () {
        Route::get('/', [\App\Http\Controllers\GeneratedDocumentController::class, 'index'])->name('index');
        Route::get('/{generatedDocument}', [\App\Http\Controllers\GeneratedDocumentController::class, 'show'])->name('show');
        Route::get('/{generatedDocument}/download', [\App\Http\Controllers\GeneratedDocumentController::class, 'download'])->name('download');
        Route::delete('/{generatedDocument}', [\App\Http\Controllers\GeneratedDocumentController::class, 'destroy'])->name('destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Backup & Restore
    |----------------------------------------------------------------------
    */
    Route::prefix('backup-restore')->name('backup-restore.')->middleware('role:Super Admin|Admin')->group(function () {
        Route::get('/', [BackupRestoreController::class, 'index'])->name('index');
        Route::post('/create', [BackupRestoreController::class, 'create'])->name('create');
        Route::get('/download/{filename}', [BackupRestoreController::class, 'download'])->name('download');
        Route::post('/restore', [BackupRestoreController::class, 'restore'])->name('restore');
        Route::post('/schedule', [BackupRestoreController::class, 'updateSchedule'])->name('schedule');
        Route::post('/purge-all', [BackupRestoreController::class, 'purgeAll'])->name('purge-all');
    });

    /*
    |----------------------------------------------------------------------
    | Inventory & Requirements Management
    |----------------------------------------------------------------------
    */
    Route::prefix('inventory')->name('inventory.')->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|Deputy Senior Teacher')->group(function () {
        // Inventory Items
        Route::resource('items', \App\Http\Controllers\Inventory\InventoryItemController::class);
        Route::post('items/{item}/adjust-stock', [\App\Http\Controllers\Inventory\InventoryItemController::class, 'adjustStock'])->name('items.adjust-stock');
        
        // Requirement Types
        Route::get('requirement-types', [\App\Http\Controllers\Inventory\RequirementTypeController::class, 'index'])->name('requirement-types.index');
        Route::post('requirement-types', [\App\Http\Controllers\Inventory\RequirementTypeController::class, 'store'])->name('requirement-types.store');
        Route::put('requirement-types/{type}', [\App\Http\Controllers\Inventory\RequirementTypeController::class, 'update'])->name('requirement-types.update');
        Route::delete('requirement-types/{type}', [\App\Http\Controllers\Inventory\RequirementTypeController::class, 'destroy'])->name('requirement-types.destroy');
        
        // Requirement Templates
        Route::resource('requirement-templates', \App\Http\Controllers\Inventory\RequirementTemplateController::class);
        Route::resource('requirement-template-assignments', \App\Http\Controllers\Inventory\RequirementTemplateAssignmentController::class);
        Route::get('academic-years/{academic_year}/terms', [\App\Http\Controllers\Inventory\AcademicYearTermsController::class, 'index'])
            ->name('academic-years.terms.index');
        
        // Student Requirements
        Route::get('student-requirements', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'index'])->name('student-requirements.index');
        Route::get('student-requirements/collect', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'collectForm'])->name('student-requirements.collect');
        Route::post('student-requirements/collect', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'collect'])->name('student-requirements.collect.store');
        Route::get('student-requirements/load-streams', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'loadStreams'])->name('student-requirements.load-streams');
        Route::get('student-requirements/load-students', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'loadStudents'])->name('student-requirements.load-students');
        Route::get('student-requirements/load-student-requirements', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'loadStudentRequirements'])->name('student-requirements.load-student-requirements');
        Route::get('student-requirements/{requirement}', [\App\Http\Controllers\Inventory\StudentRequirementController::class, 'show'])->name('student-requirements.show');

        Route::get('reports/requirements', [\App\Http\Controllers\Inventory\RequirementsReportController::class, 'index'])->name('reports.requirements');
        Route::get('reports/requirements.csv', [\App\Http\Controllers\Inventory\RequirementsReportController::class, 'csv'])->name('reports.requirements.csv');
        Route::get('reports/receipts', [\App\Http\Controllers\Inventory\InventoryReceiptsReportController::class, 'index'])->name('reports.receipts');
        Route::get('reports/receipts.csv', [\App\Http\Controllers\Inventory\InventoryReceiptsReportController::class, 'csv'])->name('reports.receipts.csv');
        
        // Requisitions
        Route::get('requisitions', [\App\Http\Controllers\Inventory\RequisitionController::class, 'index'])->name('requisitions.index');
        Route::get('requisitions/create', [\App\Http\Controllers\Inventory\RequisitionController::class, 'create'])->name('requisitions.create');
        Route::post('requisitions', [\App\Http\Controllers\Inventory\RequisitionController::class, 'store'])->name('requisitions.store');
        Route::get('requisitions/{requisition}', [\App\Http\Controllers\Inventory\RequisitionController::class, 'show'])->name('requisitions.show');
        Route::post('requisitions/{requisition}/approve', [\App\Http\Controllers\Inventory\RequisitionController::class, 'approve'])->name('requisitions.approve');
        Route::post('requisitions/{requisition}/fulfill', [\App\Http\Controllers\Inventory\RequisitionController::class, 'fulfill'])->name('requisitions.fulfill');
        Route::post('requisitions/{requisition}/reject', [\App\Http\Controllers\Inventory\RequisitionController::class, 'reject'])->name('requisitions.reject');
    });

    Route::prefix('operations')->name('operations.')->middleware('role:Super Admin|Admin|Secretary')->group(function () {
        Route::get('visitors', [\App\Http\Controllers\Operations\VisitorLogController::class, 'index'])->name('visitors.index');
        Route::get('visitors/create', [\App\Http\Controllers\Operations\VisitorLogController::class, 'create'])->name('visitors.create');
        Route::post('visitors', [\App\Http\Controllers\Operations\VisitorLogController::class, 'store'])->name('visitors.store');
        Route::post('visitors/{visitor}/checkout', [\App\Http\Controllers\Operations\VisitorLogController::class, 'checkout'])->name('visitors.checkout');

        Route::get('assets', [\App\Http\Controllers\Operations\FixedAssetController::class, 'index'])->name('assets.index');
        Route::get('assets/create', [\App\Http\Controllers\Operations\FixedAssetController::class, 'create'])->name('assets.create');
        Route::post('assets', [\App\Http\Controllers\Operations\FixedAssetController::class, 'store'])->name('assets.store');

        Route::get('concerns', [\App\Http\Controllers\Operations\ConcernController::class, 'index'])->name('concerns.index');
        Route::get('concerns/create', [\App\Http\Controllers\Operations\ConcernController::class, 'create'])->name('concerns.create');
        Route::post('concerns', [\App\Http\Controllers\Operations\ConcernController::class, 'store'])->name('concerns.store');
        Route::get('concerns/{id}', [\App\Http\Controllers\Operations\ConcernController::class, 'show'])->name('concerns.show');
        Route::put('concerns/{id}', [\App\Http\Controllers\Operations\ConcernController::class, 'update'])->name('concerns.update');
        Route::post('concerns/{id}/messages', [\App\Http\Controllers\Operations\ConcernController::class, 'storeMessage'])->name('concerns.messages.store');
    });

    /*
    |----------------------------------------------------------------------
    | Point of Sale (POS) Management
    |----------------------------------------------------------------------
    */
    Route::prefix('pos')->name('pos.')->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher|Senior Teacher|senior teacher|Supervisor|supervisor')->group(function () {
        // Products
        Route::resource('products', \App\Http\Controllers\Pos\ProductController::class);
        Route::post('products/{product}/adjust-stock', [\App\Http\Controllers\Pos\ProductController::class, 'adjustStock'])->name('products.adjust-stock');
        Route::post('products/bulk-import', [\App\Http\Controllers\Pos\ProductController::class, 'bulkImport'])->name('products.bulk-import');
        Route::get('products/template/download', [\App\Http\Controllers\Pos\ProductController::class, 'downloadTemplate'])->name('products.template.download');
        
        // Product Variants
        Route::get('products/{product}/variants', [\App\Http\Controllers\Pos\ProductVariantController::class, 'index'])->name('products.variants.index');
        Route::post('products/{product}/variants', [\App\Http\Controllers\Pos\ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::put('variants/{variant}', [\App\Http\Controllers\Pos\ProductVariantController::class, 'update'])->name('variants.update');
        Route::delete('variants/{variant}', [\App\Http\Controllers\Pos\ProductVariantController::class, 'destroy'])->name('variants.destroy');
        
        // Orders
        Route::get('orders', [\App\Http\Controllers\Pos\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [\App\Http\Controllers\Pos\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/receipt', [\App\Http\Controllers\Pos\OrderController::class, 'receipt'])->name('orders.receipt');
        Route::post('orders/{order}/update-status', [\App\Http\Controllers\Pos\OrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::post('orders/{order}/cancel', [\App\Http\Controllers\Pos\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('orders/{order}/items/{item}/fulfill', [\App\Http\Controllers\Pos\OrderController::class, 'fulfillItem'])->name('orders.items.fulfill');
        
        // Discounts
        Route::resource('discounts', \App\Http\Controllers\Pos\DiscountController::class);
        
        // Public Shop Links
        Route::resource('public-links', \App\Http\Controllers\Pos\PublicShopLinkController::class);
        Route::post('public-links/{link}/regenerate-token', [\App\Http\Controllers\Pos\PublicShopLinkController::class, 'regenerateToken'])->name('public-links.regenerate-token');
        
        // Teacher Requirements (for teachers)
        Route::get('teacher-requirements', [\App\Http\Controllers\Pos\TeacherRequirementsController::class, 'index'])->name('teacher-requirements.index');
        Route::get('teacher-requirements/{requirement}', [\App\Http\Controllers\Pos\TeacherRequirementsController::class, 'show'])->name('teacher-requirements.show');
        Route::post('teacher-requirements/{requirement}/mark-received', [\App\Http\Controllers\Pos\TeacherRequirementsController::class, 'markReceived'])->name('teacher-requirements.mark-received');
        
        // Uniform Management
        Route::get('uniforms', [\App\Http\Controllers\Pos\UniformController::class, 'index'])->name('uniforms.index');
        Route::get('uniforms/{uniform}', [\App\Http\Controllers\Pos\UniformController::class, 'show'])->name('uniforms.show');
        Route::get('uniforms/{uniform}/manage-sizes', [\App\Http\Controllers\Pos\UniformController::class, 'manageSizes'])->name('uniforms.manage-sizes');
        Route::post('uniforms/{uniform}/update-size-stock', [\App\Http\Controllers\Pos\UniformController::class, 'updateSizeStock'])->name('uniforms.update-size-stock');
        Route::get('uniforms/backorders', [\App\Http\Controllers\Pos\UniformController::class, 'backorders'])->name('uniforms.backorders');
        Route::post('orders/{order}/items/{item}/fulfill-backorder', [\App\Http\Controllers\Pos\UniformController::class, 'fulfillBackorder'])->name('orders.items.fulfill-backorder');
    });

    /*
    |----------------------------------------------------------------------
    | Library Management
    |----------------------------------------------------------------------
    */
    Route::prefix('library')->name('library.')->middleware('role:Super Admin|Admin|Secretary|Teacher|teacher')->group(function () {
        // Books
        Route::resource('books', \App\Http\Controllers\Library\BookController::class);
        
        // Library Cards
        Route::get('cards', [\App\Http\Controllers\Library\LibraryCardController::class, 'index'])->name('cards.index');
        Route::get('cards/create', [\App\Http\Controllers\Library\LibraryCardController::class, 'create'])->name('cards.create');
        Route::post('cards', [\App\Http\Controllers\Library\LibraryCardController::class, 'store'])->name('cards.store');
        Route::get('cards/{card}', [\App\Http\Controllers\Library\LibraryCardController::class, 'show'])->name('cards.show');
        Route::post('cards/{card}/renew', [\App\Http\Controllers\Library\LibraryCardController::class, 'renew'])->name('cards.renew');
        
        // Borrowings
        Route::get('borrowings', [\App\Http\Controllers\Library\BookBorrowingController::class, 'index'])->name('borrowings.index');
        Route::get('borrowings/create', [\App\Http\Controllers\Library\BookBorrowingController::class, 'create'])->name('borrowings.create');
        Route::post('borrowings', [\App\Http\Controllers\Library\BookBorrowingController::class, 'store'])->name('borrowings.store');
        Route::get('borrowings/{borrowing}', [\App\Http\Controllers\Library\BookBorrowingController::class, 'show'])->name('borrowings.show');
        Route::post('borrowings/{borrowing}/return', [\App\Http\Controllers\Library\BookBorrowingController::class, 'return'])->name('borrowings.return');
        Route::post('borrowings/{borrowing}/renew', [\App\Http\Controllers\Library\BookBorrowingController::class, 'renew'])->name('borrowings.renew');
    });

    /*
    |----------------------------------------------------------------------
    | Hostel Management
    |----------------------------------------------------------------------
    */
    Route::prefix('hostel')->name('hostel.')->middleware('role:Super Admin|Admin|Secretary')->group(function () {
        // Hostels
        Route::resource('hostels', \App\Http\Controllers\Hostel\HostelController::class);
        
        // Allocations
        Route::get('allocations', [\App\Http\Controllers\Hostel\HostelAllocationController::class, 'index'])->name('allocations.index');
        Route::get('allocations/create', [\App\Http\Controllers\Hostel\HostelAllocationController::class, 'create'])->name('allocations.create');
        Route::post('allocations', [\App\Http\Controllers\Hostel\HostelAllocationController::class, 'store'])->name('allocations.store');
        Route::get('allocations/{allocation}', [\App\Http\Controllers\Hostel\HostelAllocationController::class, 'show'])->name('allocations.show');
        Route::post('allocations/{allocation}/deallocate', [\App\Http\Controllers\Hostel\HostelAllocationController::class, 'deallocate'])->name('allocations.deallocate');
    });

    /*
    |----------------------------------------------------------------------
    | Activity Logs
    |----------------------------------------------------------------------
    */
    Route::prefix('activity-logs')->name('activity-logs.')->middleware('role:Super Admin|Admin')->group(function () {
        Route::get('/', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('index');
        Route::get('/{log}', [\App\Http\Controllers\ActivityLogController::class, 'show'])->name('show');
    });

    /*
    |----------------------------------------------------------------------
    | System Logs
    |----------------------------------------------------------------------
    */
    Route::prefix('system-logs')->name('system-logs.')->middleware('role:Super Admin')->group(function () {
        Route::get('/', [\App\Http\Controllers\SystemLogController::class, 'index'])->name('index');
        Route::post('/clear', [\App\Http\Controllers\SystemLogController::class, 'clear'])->name('clear');
        Route::get('/download', [\App\Http\Controllers\SystemLogController::class, 'download'])->name('download');
    });

    Route::prefix('admin/alerts')->name('admin.alerts.')->group(function () {
        Route::middleware('role:Super Admin')->group(function () {
            Route::get('/', [\App\Http\Controllers\AdminAlertController::class, 'index'])->name('index');
            Route::get('/inbox', [\App\Http\Controllers\AdminAlertController::class, 'inbox'])->name('inbox');
            Route::post('/{id}/acknowledge', [\App\Http\Controllers\AdminAlertController::class, 'acknowledge'])->name('acknowledge');
        });
        Route::get('/sms-balance', [\App\Http\Controllers\AdminAlertController::class, 'smsBalance'])
            ->middleware('role:Super Admin')
            ->name('sms-balance');
    });

    /*
    |--------------------------------------------------------------------------
    | Website CMS (Royal Kings public site content management)
    |--------------------------------------------------------------------------
    */
    Route::prefix('website-cms')->name('website.')
        ->middleware('role:Super Admin|Director|Admin|Secretary')
        ->group(function () {
            Route::redirect('/', '/website-cms/settings')->name('dashboard');

            Route::get('/settings', [\App\Http\Controllers\Website\WebsiteSettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [\App\Http\Controllers\Website\WebsiteSettingController::class, 'update'])->name('settings.update');

            Route::resource('pages', \App\Http\Controllers\Website\PageController::class)->except(['show']);

            Route::get('/homepage', [\App\Http\Controllers\Website\HomepageBuilderController::class, 'index'])->name('homepage.index');
            Route::post('/homepage/sections', [\App\Http\Controllers\Website\HomepageBuilderController::class, 'store'])->name('homepage.sections.store');
            Route::put('/homepage/sections/{section}', [\App\Http\Controllers\Website\HomepageBuilderController::class, 'update'])->name('homepage.sections.update');
            Route::delete('/homepage/sections/{section}', [\App\Http\Controllers\Website\HomepageBuilderController::class, 'destroy'])->name('homepage.sections.destroy');
            Route::post('/homepage/sections/reorder', [\App\Http\Controllers\Website\HomepageBuilderController::class, 'reorder'])->name('homepage.sections.reorder');

            Route::get('/media', [\App\Http\Controllers\Website\MediaLibraryController::class, 'index'])->name('media.index');
            Route::post('/media', [\App\Http\Controllers\Website\MediaLibraryController::class, 'store'])->name('media.store');
            Route::delete('/media/{mediaLibraryItem}', [\App\Http\Controllers\Website\MediaLibraryController::class, 'destroy'])->name('media.destroy');
            Route::get('/media/{mediaLibraryItem}/replace', [\App\Http\Controllers\Website\MediaLibraryController::class, 'replaceForm'])->name('media.replace');
            Route::post('/media/{mediaLibraryItem}/replace', [\App\Http\Controllers\Website\MediaLibraryController::class, 'replace'])->name('media.replace.store');

            Route::get('/testimonials', [\App\Http\Controllers\Website\TestimonialController::class, 'index'])->name('testimonials.index');
            Route::post('/testimonials', [\App\Http\Controllers\Website\TestimonialController::class, 'store'])->name('testimonials.store');
            Route::put('/testimonials/{testimonial}', [\App\Http\Controllers\Website\TestimonialController::class, 'update'])->name('testimonials.update');
            Route::delete('/testimonials/{testimonial}', [\App\Http\Controllers\Website\TestimonialController::class, 'destroy'])->name('testimonials.destroy');

            Route::resource('blogs', \App\Http\Controllers\Website\BlogController::class)->except(['show']);

            Route::resource('events', \App\Http\Controllers\Website\WebsiteEventController::class)
                ->parameters(['events' => 'websiteEvent'])
                ->except(['show']);

            Route::get('/faqs', [\App\Http\Controllers\Website\FaqController::class, 'index'])->name('faqs.index');
            Route::post('/faqs', [\App\Http\Controllers\Website\FaqController::class, 'store'])->name('faqs.store');
            Route::put('/faqs/{faq}', [\App\Http\Controllers\Website\FaqController::class, 'update'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [\App\Http\Controllers\Website\FaqController::class, 'destroy'])->name('faqs.destroy');

            Route::get('/enquiries', [\App\Http\Controllers\Website\EnquiryController::class, 'index'])->name('enquiries.index');
            Route::get('/enquiries/{enquiry}', [\App\Http\Controllers\Website\EnquiryController::class, 'show'])->name('enquiries.show');
            Route::patch('/enquiries/{enquiry}/status', [\App\Http\Controllers\Website\EnquiryController::class, 'updateStatus'])->name('enquiries.status');

            Route::get('/seo', [\App\Http\Controllers\Website\SeoManagerController::class, 'index'])->name('seo.index');
            Route::put('/seo/defaults', [\App\Http\Controllers\Website\SeoManagerController::class, 'updateDefaults'])->name('seo.defaults');
            Route::put('/seo/pages/{page}', [\App\Http\Controllers\Website\SeoManagerController::class, 'updatePage'])->name('seo.page');

            // Sprint 6: Admissions admin
            Route::get('/admissions', [\App\Http\Controllers\Website\AdmissionApplicationController::class, 'index'])->name('admissions.index');
            Route::get('/admissions/{application}', [\App\Http\Controllers\Website\AdmissionApplicationController::class, 'show'])->name('admissions.show');
            Route::patch('/admissions/{application}/status', [\App\Http\Controllers\Website\AdmissionApplicationController::class, 'updateStatus'])->name('admissions.status');
            Route::post('/admissions/{application}/enroll', [\App\Http\Controllers\Website\AdmissionApplicationController::class, 'enroll'])->name('admissions.enroll');
            Route::patch('/admissions/{application}/documents/{document}', [\App\Http\Controllers\Website\AdmissionApplicationController::class, 'verifyDocument'])->name('admissions.documents.verify');

            // Sprint 8: CMS builder
            Route::get('/menus', [\App\Http\Controllers\Website\MenuController::class, 'index'])->name('menus.index');
            Route::post('/menus', [\App\Http\Controllers\Website\MenuController::class, 'store'])->name('menus.store');
            Route::get('/blocks', [\App\Http\Controllers\Website\ReusableBlockController::class, 'index'])->name('blocks.index');
            Route::post('/blocks', [\App\Http\Controllers\Website\ReusableBlockController::class, 'store'])->name('blocks.store');
            Route::post('/pages/{page}/clone', [\App\Http\Controllers\Website\PageController::class, 'clone'])->name('pages.clone');
            Route::get('/pages/{page}/preview', [\App\Http\Controllers\Website\PageController::class, 'preview'])->name('pages.preview');

            // Sprint 9: Blog taxonomy + AI helper
            Route::get('/blog-categories', [\App\Http\Controllers\Website\BlogCategoryController::class, 'index'])->name('blog-categories.index');
            Route::post('/blog-categories', [\App\Http\Controllers\Website\BlogCategoryController::class, 'store'])->name('blog-categories.store');
            Route::post('/content-assistant/prompt', [\App\Http\Controllers\Website\ContentAssistantController::class, 'prompt'])->name('content-assistant.prompt');

            // Sprint 10: Media albums + virtual tour admin
            Route::get('/albums', [\App\Http\Controllers\Website\MediaAlbumController::class, 'index'])->name('albums.index');
            Route::post('/albums', [\App\Http\Controllers\Website\MediaAlbumController::class, 'store'])->name('albums.store');
            Route::get('/virtual-tour', [\App\Http\Controllers\Website\VirtualTourController::class, 'index'])->name('virtual-tour.index');
            Route::post('/virtual-tour', [\App\Http\Controllers\Website\VirtualTourController::class, 'store'])->name('virtual-tour.store');

            // Sprint 11: Marketing automation admin
            Route::get('/newsletter', [\App\Http\Controllers\Website\NewsletterController::class, 'index'])->name('newsletter.index');
            Route::get('/campaigns', [\App\Http\Controllers\Website\CampaignController::class, 'index'])->name('campaigns.index');
            Route::post('/campaigns', [\App\Http\Controllers\Website\CampaignController::class, 'store'])->name('campaigns.store');

            // Sprint 12: Analytics dashboard
            Route::get('/analytics', [\App\Http\Controllers\Website\WebsiteAnalyticsController::class, 'index'])->name('analytics.index');

            // Sprints 13–20: Enterprise layer admin
            Route::get('/ai-content', [\App\Http\Controllers\Website\AiContentController::class, 'index'])->name('ai.index');
            Route::post('/ai-content/generate', [\App\Http\Controllers\Website\AiContentController::class, 'generate'])->name('ai.generate');
            Route::get('/showcase', [\App\Http\Controllers\Website\StudentSpotlightController::class, 'index'])->name('showcase.index');
            Route::post('/showcase/spotlights', [\App\Http\Controllers\Website\StudentSpotlightController::class, 'storeSpotlight'])->name('showcase.spotlights.store');
            Route::post('/showcase/competitions', [\App\Http\Controllers\Website\StudentSpotlightController::class, 'storeCompetition'])->name('showcase.competitions.store');
            Route::get('/meals', [\App\Http\Controllers\Website\SchoolMealController::class, 'index'])->name('meals.index');
            Route::post('/meals', [\App\Http\Controllers\Website\SchoolMealController::class, 'store'])->name('meals.store');
            Route::get('/community', [\App\Http\Controllers\Website\CommunityAdminController::class, 'index'])->name('community.index');
            Route::patch('/community/prayers/{prayer}/approve', [\App\Http\Controllers\Website\CommunityAdminController::class, 'approvePrayer'])->name('community.prayers.approve');
            Route::patch('/community/prayers/{prayer}/feature', [\App\Http\Controllers\Website\CommunityAdminController::class, 'featurePrayer'])->name('community.prayers.feature');
            Route::patch('/community/prayers/{prayer}/answered', [\App\Http\Controllers\Website\CommunityAdminController::class, 'markPrayerAnswered'])->name('community.prayers.answered');
            Route::post('/community/alumni', [\App\Http\Controllers\Website\CommunityAdminController::class, 'storeAlumni'])->name('community.alumni.store');
            Route::post('/community/family-stories', [\App\Http\Controllers\Website\CommunityAdminController::class, 'storeFamilyStory'])->name('community.families.store');

            // Sprints 21–30: Website brand layer
            $builder = \App\Http\Controllers\Website\VisualPageBuilderController::class;
            Route::get('/pages/{page}/builder', [$builder, 'show'])->name('builder.show');
            Route::post('/pages/{page}/builder/sections', [$builder, 'addSection'])->name('builder.add-section');
            Route::put('/builder/sections/{section}', [$builder, 'updateSection'])->name('builder.update-section');
            Route::post('/builder/sections/{section}/clone', [$builder, 'cloneSection'])->name('builder.clone-section');
            Route::post('/builder/sections/{section}/toggle', [$builder, 'toggleSection'])->name('builder.toggle-section');
            Route::delete('/builder/sections/{section}', [$builder, 'destroySection'])->name('builder.destroy-section');
            Route::post('/pages/{page}/builder/reorder', [$builder, 'reorder'])->name('builder.reorder');
            Route::post('/pages/{page}/builder/autosave', [$builder, 'autosave'])->name('builder.autosave');
            Route::post('/pages/{page}/builder/snapshot', [$builder, 'snapshot'])->name('builder.snapshot');
            Route::post('/builder/snapshots/{snapshot}/restore', [$builder, 'restoreSnapshot'])->name('builder.restore-snapshot');

            Route::get('/conversion', [\App\Http\Controllers\Website\ConversionManagerController::class, 'index'])->name('conversion.index');
            Route::post('/conversion/ctas', [\App\Http\Controllers\Website\ConversionManagerController::class, 'storeCta'])->name('conversion.ctas.store');
            Route::post('/conversion/exit-intent', [\App\Http\Controllers\Website\ConversionManagerController::class, 'storeExitIntent'])->name('conversion.exit-intent.store');
            Route::post('/conversion/lead-magnets', [\App\Http\Controllers\Website\ConversionManagerController::class, 'storeLeadMagnet'])->name('conversion.magnets.store');

            Route::get('/seo-engine', [\App\Http\Controllers\Website\SeoDominanceController::class, 'index'])->name('seo-engine.index');
            Route::post('/seo-engine/keywords', [\App\Http\Controllers\Website\SeoDominanceController::class, 'storeKeyword'])->name('seo-engine.keywords.store');
            Route::put('/seo-engine/areas/{area}', [\App\Http\Controllers\Website\SeoDominanceController::class, 'updateArea'])->name('seo-engine.areas.update');

            Route::get('/brand-intelligence', [\App\Http\Controllers\Website\BrandIntelligenceController::class, 'index'])->name('brand-intelligence.index');
            Route::get('/assistant-knowledge', [\App\Http\Controllers\Website\AssistantKnowledgeController::class, 'index'])->name('assistant.index');
            Route::post('/assistant-knowledge', [\App\Http\Controllers\Website\AssistantKnowledgeController::class, 'store'])->name('assistant.store');
            Route::delete('/assistant-knowledge/{article}', [\App\Http\Controllers\Website\AssistantKnowledgeController::class, 'destroy'])->name('assistant.destroy');

            Route::get('/content-calendar', [\App\Http\Controllers\Website\ContentCalendarController::class, 'index'])->name('calendar.index');
            Route::post('/content-calendar', [\App\Http\Controllers\Website\ContentCalendarController::class, 'store'])->name('calendar.store');
            Route::put('/content-calendar/{item}', [\App\Http\Controllers\Website\ContentCalendarController::class, 'update'])->name('calendar.update');

            // Sprints 31–38: Brand elevation CMS
            Route::get('/brand', [\App\Http\Controllers\Website\BrandContentController::class, 'index'])->name('brand.index');
            Route::post('/brand', [\App\Http\Controllers\Website\BrandContentController::class, 'store'])->name('brand.store');
            Route::put('/brand/{brandItem}', [\App\Http\Controllers\Website\BrandContentController::class, 'update'])->name('brand.update');
            Route::delete('/brand/{brandItem}', [\App\Http\Controllers\Website\BrandContentController::class, 'destroy'])->name('brand.destroy');
            Route::patch('/media/{mediaLibraryItem}/quality', [\App\Http\Controllers\Website\MediaLibraryController::class, 'updateQuality'])->name('media.quality');
            Route::post('/media/{mediaLibraryItem}/optimize', [\App\Http\Controllers\Website\MediaLibraryController::class, 'optimize'])->name('media.optimize');
        });

});

/*
|--------------------------------------------------------------------------
| Public Online Admissions
|--------------------------------------------------------------------------
*/
Route::prefix('online-admissions')->group(function () {
    Route::get('/apply', [OnlineAdmissionController::class, 'showPublicForm'])->name('online-admissions.public-form');
    Route::post('/apply', [OnlineAdmissionController::class, 'storePublicApplication'])->name('online-admissions.public-submit');
});

Route::get('/join/staff', [PublicStaffRegistrationController::class, 'show'])->name('staff.public-register');
Route::get('/join/staff/bank-branches', [PublicStaffRegistrationController::class, 'bankBranches'])->name('staff.public-bank-branches');
Route::post('/join/staff', [PublicStaffRegistrationController::class, 'store'])
    ->middleware('throttle:8,60')
    ->name('staff.public-register.submit');

/*
||--------------------------------------------------------------------------
|| Public POS Shop
||--------------------------------------------------------------------------
*/
Route::prefix('shop')->name('pos.shop.')->group(function () {
    Route::get('/{token}', [\App\Http\Controllers\Pos\PublicShopController::class, 'shop'])->name('public');
    Route::post('/{token}/cart/add', [\App\Http\Controllers\Pos\PublicShopController::class, 'addToCart'])->name('cart.add');
    Route::post('/{token}/cart/update', [\App\Http\Controllers\Pos\PublicShopController::class, 'updateCart'])->name('cart.update');
    Route::post('/{token}/cart/remove', [\App\Http\Controllers\Pos\PublicShopController::class, 'removeFromCart'])->name('cart.remove');
    Route::get('/{token}/cart', [\App\Http\Controllers\Pos\PublicShopController::class, 'getCart'])->name('cart.get');
    Route::post('/{token}/discount/apply', [\App\Http\Controllers\Pos\PublicShopController::class, 'applyDiscount'])->name('discount.apply');
    Route::get('/{token}/checkout', [\App\Http\Controllers\Pos\PublicShopController::class, 'checkout'])->name('checkout');
    Route::post('/{token}/checkout', [\App\Http\Controllers\Pos\PublicShopController::class, 'processCheckout'])->name('checkout.process');
    Route::get('/{token}/order/{order}/confirmation', [\App\Http\Controllers\Pos\PublicShopController::class, 'orderConfirmation'])->name('order-confirmation');
    Route::get('/{token}/order/{order}/payment', [\App\Http\Controllers\Pos\PaymentController::class, 'initiatePayment'])->name('payment');
    Route::post('/{token}/order/{order}/payment', [\App\Http\Controllers\Pos\PaymentController::class, 'initiatePayment'])->name('payment.initiate');
    Route::get('/{token}/order/{order}/payment-status', [\App\Http\Controllers\Pos\PaymentController::class, 'paymentStatus'])->name('payment-status');
    Route::post('/{token}/order/{order}/verify-payment', [\App\Http\Controllers\Pos\PaymentController::class, 'verifyPayment'])->name('verify-payment');
});

// Include teacher routes
require __DIR__.'/teacher.php';

// Include senior teacher routes
require __DIR__.'/senior_teacher.php';
