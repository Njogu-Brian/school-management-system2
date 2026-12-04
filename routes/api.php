<?php

use App\Http\Controllers\Api\ApiSeniorTeacherController;
use App\Http\Controllers\Api\ApiAccountController;
use App\Http\Controllers\Api\ApiNotificationPreferencesController;
use App\Http\Controllers\Api\ApiStaffClockController;
use App\Http\Controllers\Api\ApiKemisController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ApiExamReportsController;
use App\Http\Controllers\Api\ApiFeeClearanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group assigned
| the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/login/google', [AuthApiController::class, 'loginWithGoogle']);
Route::post('/login/otp/request', [AuthApiController::class, 'requestLoginOtp']);
Route::post('/login/otp/verify', [AuthApiController::class, 'verifyLoginOtp']);
Route::post('/login/pin', [AuthApiController::class, 'loginWithPin'])->middleware('throttle:8,1');
Route::post('/login/biometric', [AuthApiController::class, 'loginWithBiometric'])->middleware('throttle:8,1');
Route::post('/password/email', [AuthApiController::class, 'requestPasswordResetEmailLink']);
Route::post('/password/sms-link', [AuthApiController::class, 'requestPasswordResetSmsLink']);
Route::post('/password/otp', [AuthApiController::class, 'requestPasswordResetOtp']);
Route::post('/password/verify-otp', [AuthApiController::class, 'verifyPasswordResetOtp']);
Route::post('/password/reset', [AuthApiController::class, 'resetPassword']);

/** Mobile crash ingest — auth optional (login-screen crashes). Rate-limited to protect AWS. */
Route::post('/app-issues', [\App\Http\Controllers\Api\ApiAppIssuesController::class, 'store'])
    ->middleware('throttle:20,1');

/** BioTime office-PC punch push (token in X-BioTime-Token). */
Route::prefix('integrations/biotime')->group(function () {
    $ingest = \App\Http\Controllers\Api\ApiBioTimeIngestController::class;
    Route::get('/health', [$ingest, 'health']);
    Route::get('/employees', [$ingest, 'employees']);
    Route::post('/punches', [$ingest, 'store']);
});

/*
|--------------------------------------------------------------------------
| Parent account claim (first-time self-service signup) — public
|--------------------------------------------------------------------------
*/
Route::prefix('parent-claim')->middleware('parent.claim.enabled')->group(function () {
    $claim = \App\Http\Controllers\Api\ApiParentClaimController::class;
    Route::post('/otp/request', [$claim, 'requestOtp']);
    Route::post('/otp/verify', [$claim, 'verifyOtp']);
    Route::post('/verify-admission', [$claim, 'verifyAdmission']);
    Route::post('/complete', [$claim, 'complete']);
});

/** School name + logo from portal Settings (General); no auth — for mobile sign-in screen. */
Route::get('/app-branding', [\App\Http\Controllers\Api\ApiAppBrandingController::class, 'show']);
Route::get('/public/announcements', [\App\Http\Controllers\Api\ApiAnnouncementController::class, 'publicIndex']);

/** Control-plane: school code → tenant API URL (DB-per-school SaaS). */
Route::get('/schools/resolve', [\App\Http\Controllers\Api\ApiSchoolResolveController::class, 'resolve']);

/*
|--------------------------------------------------------------------------
| Public Website API (Next.js frontend — no auth)
|--------------------------------------------------------------------------
*/
Route::prefix('website')->group(function () {
    $api = \App\Http\Controllers\Api\Website\WebsiteApiController::class;
    Route::get('/settings', [$api, 'settings']);
    Route::get('/homepage', [$api, 'homepage']);
    Route::get('/pages/{slug}', [$api, 'page']);
    Route::get('/blogs', [$api, 'blogs']);
    Route::get('/blogs/search', [$api, 'searchBlogs']);
    Route::get('/blogs/{slug}', [$api, 'blog']);
    Route::get('/events', [$api, 'events']);
    Route::get('/events/{slug}', [$api, 'event']);
    Route::get('/testimonials', [$api, 'testimonials']);
    Route::get('/gallery', [$api, 'gallery']);
    Route::get('/media/hero', [$api, 'heroMedia']);
    Route::get('/faqs', [$api, 'faqs']);
    Route::get('/brand', [\App\Http\Controllers\Api\Website\WebsiteBrandApiController::class, 'index']);
    Route::post('/enquiry', [$api, 'enquiry']);

    // Sprint 6: Admissions engine
    $admissions = \App\Http\Controllers\Api\Website\AdmissionApplicationApiController::class;
    Route::post('/admissions/start', [$admissions, 'start']);
    Route::get('/admissions/options', [$admissions, 'options']);
    Route::post('/admissions/{token}/step', [$admissions, 'saveStep']);
    Route::post('/admissions/{token}/documents', [$admissions, 'uploadDocument']);
    Route::post('/admissions/{token}/submit', [$admissions, 'submit']);
    Route::get('/admissions/track/{applicationNo}', [$admissions, 'track']);

    // Sprint 9: SEO public endpoints
    Route::get('/sitemap.xml', [\App\Http\Controllers\Api\Website\WebsiteSeoController::class, 'sitemap']);
    Route::get('/robots.txt', [\App\Http\Controllers\Api\Website\WebsiteSeoController::class, 'robots']);

    // Sprint 10: Virtual tour
    Route::get('/virtual-tour', [\App\Http\Controllers\Api\Website\WebsiteMediaApiController::class, 'virtualTour']);
    Route::get('/gallery/albums', [\App\Http\Controllers\Api\Website\WebsiteMediaApiController::class, 'albums']);

    // Sprint 11: Newsletter
    Route::post('/newsletter/subscribe', [\App\Http\Controllers\Api\Website\NewsletterApiController::class, 'subscribe']);

    // Sprint 12: Analytics tracking (public)
    $analytics = \App\Http\Controllers\Api\Website\WebsiteAnalyticsApiController::class;
    Route::post('/analytics/page-view', [$analytics, 'trackView']);
    Route::post('/analytics/event', [$analytics, 'trackEvent']);

    // Sprint 13: Public school assistant
    Route::post('/assistant/chat', [\App\Http\Controllers\Api\Website\SchoolAssistantApiController::class, 'chat']);

    // Sprint 14: Student showcase
    Route::get('/showcase', [\App\Http\Controllers\Api\Website\StudentShowcaseApiController::class, 'index']);

    // Sprint 15: Live website panel (CMS meals + public noticeboard)
    $live = \App\Http\Controllers\Api\Website\LiveOperationsApiController::class;
    Route::get('/live', [$live, 'dashboard']);
    Route::get('/live/noticeboard', [$live, 'noticeboard']);
    Route::get('/live/status', [$live, 'schoolStatus']);
    Route::get('/live/meals', [$live, 'meals']);

    // Community (public website)
    $community = \App\Http\Controllers\Api\Website\CommunityApiController::class;
    Route::get('/community', [$community, 'index']);
    Route::post('/community/referrals', [$community, 'submitReferral']);
    Route::post('/community/prayer-requests', [$community, 'submitPrayer']);

    // Sprints 21–30: Conversion, SEO, events
    $conversion = \App\Http\Controllers\Api\Website\ConversionApiController::class;
    Route::get('/conversion/ctas', [$conversion, 'ctas']);
    Route::post('/conversion/cta-click', [$conversion, 'trackCta']);
    Route::get('/conversion/exit-intent', [$conversion, 'exitIntent']);
    Route::post('/conversion/exit-intent/convert', [$conversion, 'exitConvert']);
    Route::get('/conversion/lead-magnets', [$conversion, 'leadMagnets']);
    Route::post('/conversion/lead-magnets/{slug}/download', [$conversion, 'downloadLeadMagnet']);

    $seoEngine = \App\Http\Controllers\Api\Website\SeoDominanceApiController::class;
    Route::get('/seo/schema', [$seoEngine, 'schema']);
    Route::post('/seo/score', [$seoEngine, 'score']);
    Route::get('/seo/local-areas', [$seoEngine, 'localAreas']);
    Route::get('/seo/local-areas/{slug}', [$seoEngine, 'area']);

    Route::post('/events/{slug}/register', [\App\Http\Controllers\Api\Website\EventRegistrationApiController::class, 'register']);
});

Route::middleware(['auth:sanctum', \App\Http\Middleware\TouchLastSeen::class])->group(function () {
    // Sprint 7: Parent portal website connector
    Route::prefix('website/parent')->group(function () {
        $parent = \App\Http\Controllers\Api\Website\ParentPortalApiController::class;
        Route::get('/dashboard', [$parent, 'dashboard']);
        Route::get('/children', [$parent, 'children']);
        Route::get('/children/{student}', [$parent, 'child']);
        Route::get('/children/{student}/statement', [$parent, 'statement']);
        Route::get('/children/{student}/attendance', [$parent, 'attendance']);
        Route::get('/children/{student}/payment-link', [$parent, 'paymentLink']);
        Route::get('/report-cards', [$parent, 'reportCards']);
        Route::get('/announcements', [$parent, 'announcements']);
    });

    // Sprint 13: AI content (website CMS staff)
    Route::prefix('website/ai')->group(function () {
        $ai = \App\Http\Controllers\Api\Website\AiContentApiController::class;
        Route::get('/logs', [$ai, 'index']);
        Route::post('/generate', [$ai, 'generate']);
        Route::get('/logs/{id}', [$ai, 'show']);
    });

    Route::get('/user', [AuthApiController::class, 'user']);
    Route::get('/kemis/options', [ApiKemisController::class, 'options']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Parent profile review (post-claim, data-only, no file uploads)
    Route::get('/parent/profile-review', [\App\Http\Controllers\Api\ApiParentProfileReviewController::class, 'show']);
    Route::put('/parent/profile-review', [\App\Http\Controllers\Api\ApiParentProfileReviewController::class, 'update']);
    Route::post('/parent/profile-review/complete', [\App\Http\Controllers\Api\ApiParentProfileReviewController::class, 'complete']);
    Route::get('/parent/identity-gate', [\App\Http\Controllers\Api\ApiParentIdentityGateController::class, 'show']);
    Route::put('/parent/identity-gate', [\App\Http\Controllers\Api\ApiParentIdentityGateController::class, 'update']);
    Route::get('/parent/forced-actions', [\App\Http\Controllers\Api\ApiParentForcedActionsController::class, 'index']);
    Route::post('/parent/forced-actions/{id}/complete', [\App\Http\Controllers\Api\ApiParentForcedActionsController::class, 'complete']);
    Route::post('/parent/forced-actions', [\App\Http\Controllers\Api\ApiParentForcedActionsController::class, 'storeForParent']);
    Route::post('/parent/documents/id-card', [\App\Http\Controllers\Api\ApiStudentDocumentsController::class, 'storeParentIdCard']);
    Route::get('/parent/documents', [\App\Http\Controllers\Api\ApiStudentDocumentsController::class, 'listParentDocuments']);
    Route::get('/parent/documents/{documentId}/download', [\App\Http\Controllers\Api\ApiStudentDocumentsController::class, 'downloadParentDocument']);
    Route::get('/parent/transport-options', [\App\Http\Controllers\Api\ApiParentTransportController::class, 'options']);
    Route::get('/students/{student}/co-curricular', [\App\Http\Controllers\Api\ApiParentCoCurricularController::class, 'show']);
    Route::post('/students/{student}/co-curricular', [\App\Http\Controllers\Api\ApiParentCoCurricularController::class, 'store']);
    Route::post('/students/{student}/co-curricular/requests/{changeRequest}/cancel', [\App\Http\Controllers\Api\ApiParentCoCurricularController::class, 'cancel']);
    Route::get('/attendance/reason-codes', [\App\Http\Controllers\Api\ApiParentAttendanceController::class, 'reasonCodes']);
    Route::get('/students/{student}/attendance-absence', [\App\Http\Controllers\Api\ApiParentAttendanceController::class, 'history']);
    Route::post('/students/{student}/attendance-absence', [\App\Http\Controllers\Api\ApiParentAttendanceController::class, 'store']);
    Route::get('/students/{student}/requirements', [\App\Http\Controllers\Api\ApiParentRequirementsController::class, 'show']);

    // POS shop (requirements + uniforms)
    Route::get('/pos/payment-instructions', [\App\Http\Controllers\Api\ApiPosController::class, 'paymentInstructions']);
    Route::get('/students/{student}/pos/requirements-catalog', [\App\Http\Controllers\Api\ApiPosController::class, 'requirementsCatalog']);
    Route::get('/pos/uniforms', [\App\Http\Controllers\Api\ApiPosController::class, 'uniforms']);
    Route::post('/pos/uniforms', [\App\Http\Controllers\Api\ApiPosController::class, 'upsertUniform']);
    Route::patch('/pos/uniforms/{product}/stock', [\App\Http\Controllers\Api\ApiPosController::class, 'updateUniformStock']);
    Route::get('/pos/orders', [\App\Http\Controllers\Api\ApiPosController::class, 'indexOrders']);
    Route::get('/pos/orders/{order}', [\App\Http\Controllers\Api\ApiPosController::class, 'showOrder']);
    Route::post('/students/{student}/pos/orders', [\App\Http\Controllers\Api\ApiPosController::class, 'storeOrder']);
    Route::post('/admin/students/{student}/pos/orders', [\App\Http\Controllers\Api\ApiPosController::class, 'storeOrder']);
    Route::post('/pos/orders/{order}/confirm-payment', [\App\Http\Controllers\Api\ApiPosController::class, 'confirmPayment']);
    Route::patch('/pos/orders/{order}/status', [\App\Http\Controllers\Api\ApiPosController::class, 'updateStatus']);
    Route::get('/pos/orders/{order}/receipt', [\App\Http\Controllers\Api\ApiPosController::class, 'receipt']);

    // Parent family wallet (Users app)
    Route::get('/parent-wallet', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'show']);
    Route::post('/parent-wallet/top-up', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'topUp']);
    Route::post('/parent-wallet/pay', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'pay']);
    Route::get('/parent-wallet/saving-plans', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'listSavingPlans']);
    Route::post('/parent-wallet/saving-plans', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'storeSavingPlan']);
    Route::patch('/parent-wallet/saving-plans/{id}', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'updateSavingPlan']);
    Route::delete('/parent-wallet/saving-plans/{id}', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'destroySavingPlan']);
    Route::post('/parent-wallet/saving-plans/{id}/pay-now', [\App\Http\Controllers\Api\ApiParentWalletController::class, 'paySavingPlanNow']);

    Route::post('/password/change', [ApiAccountController::class, 'changePassword']);
    Route::put('/account/unlock-pin', [ApiAccountController::class, 'setUnlockPin']);
    Route::delete('/account/unlock-pin', [ApiAccountController::class, 'clearUnlockPin']);
    Route::put('/account/biometric-unlock', [ApiAccountController::class, 'registerBiometricUnlock']);
    Route::delete('/account/biometric-unlock', [ApiAccountController::class, 'revokeBiometricUnlock']);
    Route::post('/account/google/link', [ApiAccountController::class, 'linkGoogle']);
    Route::delete('/account/google', [ApiAccountController::class, 'unlinkGoogle']);
    Route::get('/users/password-change-targets', [\App\Http\Controllers\Api\ApiForcePasswordChangeController::class, 'targets']);
    Route::post('/users/require-password-change', [\App\Http\Controllers\Api\ApiForcePasswordChangeController::class, 'requireChange']);
    Route::post('/device-tokens', [\App\Http\Controllers\Api\ApiDeviceTokenController::class, 'store']);
    Route::post('/device-tokens/revoke', [\App\Http\Controllers\Api\ApiDeviceTokenController::class, 'destroy']);
    Route::get('/notification-preferences', [ApiNotificationPreferencesController::class, 'show']);
    Route::put('/notification-preferences', [ApiNotificationPreferencesController::class, 'update']);
    Route::get('/admin-alerts', [\App\Http\Controllers\AdminAlertController::class, 'index']);
    Route::post('/admin-alerts/{id}/acknowledge', [\App\Http\Controllers\AdminAlertController::class, 'acknowledge']);
    Route::get('/staff-attendance/geofence', [ApiStaffClockController::class, 'geofence']);
    Route::put('/staff-attendance/geofence', [ApiStaffClockController::class, 'updateGeofence']);
    Route::get('/staff-attendance/me/today', [ApiStaffClockController::class, 'today']);
    Route::get('/staff-attendance/me/history', [ApiStaffClockController::class, 'history']);
    Route::get('/staff-attendance/me/calendar', [ApiStaffClockController::class, 'calendar']);
    Route::get('/staff-attendance/clock-roster', [ApiStaffClockController::class, 'clockRoster']);
    Route::get('/staff-attendance/staff/history', [ApiStaffClockController::class, 'staffHistory']);
    Route::post('/staff-attendance/clock-in', [ApiStaffClockController::class, 'clockIn']);
    Route::post('/staff-attendance/clock-out', [ApiStaffClockController::class, 'clockOut']);

    Route::get('/search', [\App\Http\Controllers\Api\ApiSearchController::class, 'index']);
    Route::get('/search/suggest', [\App\Http\Controllers\Api\ApiSearchController::class, 'suggest']);
    Route::get('/audit-trail', [\App\Http\Controllers\Api\ApiAuditTrailController::class, 'index']);
    Route::get('/audit-trail/{id}', [\App\Http\Controllers\Api\ApiAuditTrailController::class, 'show']);
    Route::get('/sessions', [\App\Http\Controllers\Api\ApiSessionController::class, 'index']);
    Route::post('/sessions/revoke', [\App\Http\Controllers\Api\ApiSessionController::class, 'revoke']);
    Route::post('/auth/refresh', [\App\Http\Controllers\Api\ApiSessionController::class, 'refresh']);
    Route::get('/analytics/executive', [\App\Http\Controllers\Api\ApiAnalyticsController::class, 'executive']);

    Route::get('/dashboard/stats', [\App\Http\Controllers\Api\ApiDashboardController::class, 'stats']);
    Route::get('/finance/summary', [\App\Http\Controllers\Api\ApiFinanceSummaryController::class, 'show']);
    Route::get('/finance/fee-balances', [\App\Http\Controllers\Api\ApiFinanceSummaryController::class, 'feeBalances']);
    Route::get('/parent/family-fees', [\App\Http\Controllers\Api\ApiParentFamilyFeesController::class, 'summary']);
    Route::post('/parent/family-fees/prompt', [\App\Http\Controllers\Api\ApiParentFamilyFeesController::class, 'prompt']);
    Route::get('/operations/summary', [\App\Http\Controllers\Api\ApiOperationsSummaryController::class, 'show']);
    Route::get('/approvals', [\App\Http\Controllers\Api\ApiApprovalsController::class, 'index']);
    Route::get('/approvals/{compositeId}', [\App\Http\Controllers\Api\ApiApprovalsController::class, 'show'])
        ->where('compositeId', '.*');
    Route::post('/approvals/{compositeId}/approve', [\App\Http\Controllers\Api\ApiApprovalsController::class, 'approve'])
        ->where('compositeId', '.*');
    Route::post('/approvals/{compositeId}/reject', [\App\Http\Controllers\Api\ApiApprovalsController::class, 'reject'])
        ->where('compositeId', '.*');

    Route::prefix('admissions')->group(function () {
        $admissions = \App\Http\Controllers\Api\ApiAdmissionsController::class;
        Route::get('/stats', [$admissions, 'stats']);
        Route::get('/', [$admissions, 'index']);
        Route::post('/', [$admissions, 'store']);
        Route::get('/{admission}/files/{field}', [$admissions, 'downloadFile']);
        Route::put('/{admission}/status', [$admissions, 'updateStatus']);
        Route::post('/{admission}/waitlist', [$admissions, 'waitlist']);
        Route::post('/{admission}/reject', [$admissions, 'reject']);
        Route::post('/{admission}/enroll', [$admissions, 'enroll']);
        Route::get('/{admission}/interview-subjects', [$admissions, 'interviewSubjects']);
        Route::post('/{admission}/interview', [$admissions, 'recordInterview']);
        Route::post('/{admission}/interview-fee', [$admissions, 'allocateInterviewFee']);
        Route::put('/{admission}/form', [$admissions, 'updateForm']);
        Route::get('/{admission}/form/print', [$admissions, 'printForm']);
        Route::post('/{admission}/documents', [$admissions, 'uploadDocument']);
        Route::get('/{admission}', [$admissions, 'show']);
    });
    Route::get('/student-categories', [\App\Http\Controllers\Api\ApiStudentWriteController::class, 'categories']);
    Route::get('/students/search', [\App\Http\Controllers\Students\StudentController::class, 'search']);
    Route::get('/students/parents-contact', [\App\Http\Controllers\Api\ApiStudentController::class, 'parentsContact']);
    Route::get('/students/archived', [\App\Http\Controllers\Api\ApiStudentController::class, 'archived']);
    Route::get('/students', [\App\Http\Controllers\Api\ApiStudentController::class, 'index']);
    Route::post('/students', [\App\Http\Controllers\Api\ApiStudentWriteController::class, 'store']);
    Route::get('/students/{id}/stats', [\App\Http\Controllers\Api\ApiStudentController::class, 'stats']);
    Route::get('/students/{student}/assessment-history', [\App\Http\Controllers\Api\ApiStudentAssessmentController::class, 'assessmentHistory']);
    Route::get('/students/{student}/academic-summary', [\App\Http\Controllers\Api\ApiStudentAssessmentController::class, 'academicSummary']);
    Route::get('/students/{id}/attendance-calendar', [\App\Http\Controllers\Api\ApiStudentController::class, 'attendanceCalendar']);
    Route::get('/students/{id}/statement', [\App\Http\Controllers\Api\ApiStudentStatementController::class, 'show']);
    Route::get('/students/{id}/financial-notes', [\App\Http\Controllers\Api\ApiFinancialNoteController::class, 'index']);
    Route::post('/students/{id}/financial-notes', [\App\Http\Controllers\Api\ApiFinancialNoteController::class, 'store']);
    Route::delete('/students/{id}/financial-notes/{financialNote}', [\App\Http\Controllers\Api\ApiFinancialNoteController::class, 'destroy']);
    Route::get('/students/{id}/profile-update-link', [\App\Http\Controllers\Api\ApiStudentWriteController::class, 'profileUpdateLink']);
    Route::post('/students/{id}/update', [\App\Http\Controllers\Api\ApiStudentWriteController::class, 'update']);
    Route::post('/students/{id}/mpesa/prompt', [\App\Http\Controllers\Api\ApiMpesaPaymentController::class, 'prompt']);
    Route::get('/students/{id}/mpesa/payment-link', [\App\Http\Controllers\Api\ApiMpesaPaymentController::class, 'paymentLinkUrl']);
    Route::get('/students/{id}/fee-clearance', [ApiFeeClearanceController::class, 'show']);
    Route::get('/students/{id}/documents', [\App\Http\Controllers\Api\ApiStudentDocumentsController::class, 'index']);
    Route::post('/students/{id}/documents', [\App\Http\Controllers\Api\ApiStudentDocumentsController::class, 'store']);
    Route::get('/students/{studentId}/documents/{documentId}/download', [\App\Http\Controllers\Api\ApiStudentDocumentsController::class, 'download']);
    Route::get('/students/{studentId}/medical-records', [\App\Http\Controllers\Api\ApiMedicalRecordsController::class, 'index']);
    Route::post('/students/{studentId}/medical-records', [\App\Http\Controllers\Api\ApiMedicalRecordsController::class, 'store']);
    Route::get('/students/{studentId}/medical-records/{id}', [\App\Http\Controllers\Api\ApiMedicalRecordsController::class, 'show']);
    Route::post('/students/{studentId}/medical-records/{id}/certificate', [\App\Http\Controllers\Api\ApiMedicalRecordsController::class, 'uploadCertificate']);
    Route::get('/students/{id}/parent-credentials', [\App\Http\Controllers\Api\ApiParentCredentialsController::class, 'show']);
    Route::post('/students/{id}/parent-credentials/reset', [\App\Http\Controllers\Api\ApiParentCredentialsController::class, 'reset']);
    Route::post('/students/{id}/parent-credentials/require-password-change', [\App\Http\Controllers\Api\ApiParentCredentialsController::class, 'requirePasswordChange']);
    Route::get('/students/{id}', [\App\Http\Controllers\Api\ApiStudentController::class, 'show']);
    Route::get('/invoices', [\App\Http\Controllers\Api\ApiInvoiceController::class, 'index']);
    Route::get('/invoices/{id}', [\App\Http\Controllers\Api\ApiInvoiceController::class, 'show']);
    Route::get('/fee-structures', [\App\Http\Controllers\Api\ApiFeeStructureController::class, 'index']);
    Route::get('/payments', [\App\Http\Controllers\Api\ApiPaymentController::class, 'index']);
    Route::get('/payments/{id}', [\App\Http\Controllers\Api\ApiPaymentController::class, 'show']);
    Route::post('/payments', [\App\Http\Controllers\Api\ApiPaymentController::class, 'store']);
    Route::prefix('jenga')->group(function () {
        Route::post('/token', [\App\Http\Controllers\Api\ApiJengaController::class, 'token']);
        Route::get('/accounts/{countryCode}/{accountNumber}/inquiry', [\App\Http\Controllers\Api\ApiJengaController::class, 'accountInquiry']);
        Route::get('/accounts/{countryCode}/{accountId}/balance', [\App\Http\Controllers\Api\ApiJengaController::class, 'accountBalance']);
        Route::get('/accounts/{countryCode}/{accountNumber}/mini-statement', [\App\Http\Controllers\Api\ApiJengaController::class, 'miniStatement']);
        Route::post('/accounts/full-statement', [\App\Http\Controllers\Api\ApiJengaController::class, 'fullStatement']);

        Route::post('/collect/stk-ussd-push', [\App\Http\Controllers\Api\ApiJengaController::class, 'stkUssdPush']);

        Route::post('/disburse/mobile-wallet', [\App\Http\Controllers\Api\ApiJengaController::class, 'disburseMobile']);
        Route::post('/disburse/within-equity', [\App\Http\Controllers\Api\ApiJengaController::class, 'disburseWithinEquity']);
        Route::post('/disburse/rtgs', [\App\Http\Controllers\Api\ApiJengaController::class, 'disburseRtgs']);
        Route::get('/disburse/rtgs/payment-purposes', [\App\Http\Controllers\Api\ApiJengaController::class, 'rtgsPaymentPurposes']);

        Route::get('/queries/transactions/{reference}', [\App\Http\Controllers\Api\ApiJengaController::class, 'queryTransactionDetails']);
        Route::get('/queries/billers', [\App\Http\Controllers\Api\ApiJengaController::class, 'billers']);
        Route::get('/queries/merchants', [\App\Http\Controllers\Api\ApiJengaController::class, 'merchants']);
        Route::post('/signed-proxy', [\App\Http\Controllers\Api\ApiJengaController::class, 'signedProxy']);
    });

    Route::get('/finance/transactions', [\App\Http\Controllers\Api\ApiFinanceTransactionsController::class, 'index']);
    Route::post('/finance/transactions/mark-swimming', [\App\Http\Controllers\Finance\BankStatementController::class, 'bulkMarkAsSwimming']);
    Route::post('/finance/transactions/{bankStatement}/confirm', [\App\Http\Controllers\Finance\BankStatementController::class, 'confirm']);
    Route::post('/finance/transactions/{bankStatement}/reject', [\App\Http\Controllers\Finance\BankStatementController::class, 'reject']);
    Route::post('/finance/transactions/{bankStatement}/share', [\App\Http\Controllers\Finance\BankStatementController::class, 'share']);
    Route::post('/finance/transactions/{bankStatement}/assign', [\App\Http\Controllers\Finance\BankStatementController::class, 'assign']);
    Route::get('/finance/transactions/{id}', [\App\Http\Controllers\Api\ApiFinanceTransactionsController::class, 'show']);

    Route::get('/classes', [\App\Http\Controllers\Api\ApiClassroomController::class, 'index']);
    Route::get('/classes/{classId}/streams', [\App\Http\Controllers\Api\ApiClassroomController::class, 'streams']);
    Route::get('/classes/{classId}/subjects', [\App\Http\Controllers\Api\ApiClassroomController::class, 'subjects']);
    Route::get('/teacher-assignments/stream-slots', [\App\Http\Controllers\Api\ApiTeacherAssignmentController::class, 'streamSlots']);
    Route::get('/staff/{id}/teaching-assignments', [\App\Http\Controllers\Api\ApiTeacherAssignmentController::class, 'show']);
    Route::put('/staff/{id}/teaching-assignments', [\App\Http\Controllers\Api\ApiTeacherAssignmentController::class, 'update']);
    Route::get('/staff/{id}/archive-preview', [\App\Http\Controllers\Api\ApiStaffController::class, 'archivePreview']);
    Route::post('/staff/{id}/archive', [\App\Http\Controllers\Api\ApiStaffController::class, 'archive']);
    Route::get('/staff/filter-options', [\App\Http\Controllers\Api\ApiStaffController::class, 'filterOptions']);
    Route::get('/staff', [\App\Http\Controllers\Api\ApiStaffController::class, 'index']);
    Route::get('/staff/{id}/leave-balances', [\App\Http\Controllers\Api\ApiStaffController::class, 'leaveBalances']);
    Route::get('/staff/{id}/attendance-history', [\App\Http\Controllers\Api\ApiStaffController::class, 'attendanceHistory']);
    Route::get('/staff/{id}/documents', [\App\Http\Controllers\Api\ApiStaffDocumentsController::class, 'index']);
    Route::post('/staff/{id}/documents', [\App\Http\Controllers\Api\ApiStaffDocumentsController::class, 'store']);
    Route::get('/staff/{staffId}/documents/{documentId}/download', [\App\Http\Controllers\Api\ApiStaffDocumentsController::class, 'download']);
    Route::get('/staff/{staffId}/performance-reviews', [\App\Http\Controllers\Api\ApiStaffPerformanceController::class, 'index']);
    Route::get('/staff/{staffId}/performance-reviews/{id}', [\App\Http\Controllers\Api\ApiStaffPerformanceController::class, 'show']);
    Route::get('/staff/{staffId}/training-records', [\App\Http\Controllers\Api\ApiStaffTrainingController::class, 'index']);
    Route::get('/staff/{staffId}/training-records/{id}', [\App\Http\Controllers\Api\ApiStaffTrainingController::class, 'show']);
    Route::post('/staff/{id}/reset-password', [\App\Http\Controllers\Api\ApiStaffController::class, 'resetPassword']);
    Route::post('/staff/{id}/require-password-change', [\App\Http\Controllers\Api\ApiStaffController::class, 'requirePasswordChange']);
    Route::post('/staff/{id}/resend-credentials', [\App\Http\Controllers\Api\ApiStaffController::class, 'resendCredentials']);
    Route::get('/staff/{id}', [\App\Http\Controllers\Api\ApiStaffController::class, 'show']);
    Route::put('/staff/{id}', [\App\Http\Controllers\Api\ApiStaffController::class, 'update']);
    Route::post('/staff/{id}/photo', [\App\Http\Controllers\Api\ApiStaffController::class, 'uploadPhoto']);
    Route::get('/payroll-records', [\App\Http\Controllers\Api\ApiPayrollRecordsController::class, 'index']);
    Route::get('/payroll-records/{id}', [\App\Http\Controllers\Api\ApiPayrollRecordsController::class, 'show']);
    Route::get('/payroll-records/{id}/payslip/download', [\App\Http\Controllers\Api\ApiPayslipController::class, 'download']);
    Route::get('/vehicles', [\App\Http\Controllers\Api\ApiVehicleController::class, 'index']);
    Route::get('/vehicles/{id}', [\App\Http\Controllers\Api\ApiVehicleController::class, 'show']);
    Route::post('/vehicles', [\App\Http\Controllers\Api\ApiVehicleController::class, 'store']);
    Route::put('/vehicles/{id}', [\App\Http\Controllers\Api\ApiVehicleController::class, 'update']);
    Route::delete('/vehicles/{id}', [\App\Http\Controllers\Api\ApiVehicleController::class, 'destroy']);
    Route::get('/routes', [\App\Http\Controllers\Api\ApiRouteController::class, 'index']);
    Route::post('/routes', [\App\Http\Controllers\Api\ApiRouteController::class, 'store']);
    Route::get('/routes/{id}', [\App\Http\Controllers\Api\ApiRouteController::class, 'show']);
    Route::get('/routes/{id}/students', [\App\Http\Controllers\Api\ApiRouteController::class, 'students']);
    Route::post('/routes/{id}/assign-student', [\App\Http\Controllers\Api\ApiRouteController::class, 'assignStudent']);
    Route::put('/routes/{id}', [\App\Http\Controllers\Api\ApiRouteController::class, 'update']);
    Route::delete('/routes/{id}', [\App\Http\Controllers\Api\ApiRouteController::class, 'destroy']);
    Route::get('/routes/{id}/fee-clearance-roster', [ApiFeeClearanceController::class, 'tripRoster']);

    Route::get('/student-assignments', [\App\Http\Controllers\Api\ApiStudentAssignmentController::class, 'index']);
    Route::post('/student-assignments', [\App\Http\Controllers\Api\ApiStudentAssignmentController::class, 'store']);
    Route::post('/student-assignments/assign-to-trip', [\App\Http\Controllers\Api\ApiStudentAssignmentController::class, 'assignToTrip']);
    Route::get('/student-assignments/{id}', [\App\Http\Controllers\Api\ApiStudentAssignmentController::class, 'show']);
    Route::put('/student-assignments/{id}', [\App\Http\Controllers\Api\ApiStudentAssignmentController::class, 'update']);
    Route::delete('/student-assignments/{id}', [\App\Http\Controllers\Api\ApiStudentAssignmentController::class, 'destroy']);

    Route::get('/transport/special-assignments', [\App\Http\Controllers\Api\ApiTransportSpecialAssignmentController::class, 'index']);
    Route::post('/transport/special-assignments', [\App\Http\Controllers\Api\ApiTransportSpecialAssignmentController::class, 'store']);
    Route::post('/transport/special-assignments/{id}/approve', [\App\Http\Controllers\Api\ApiTransportSpecialAssignmentController::class, 'approve']);
    Route::post('/transport/special-assignments/{id}/cancel', [\App\Http\Controllers\Api\ApiTransportSpecialAssignmentController::class, 'cancel']);
    Route::get('/leave-types', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'leaveTypes']);
    Route::post('/leave-types', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'storeLeaveType']);
    Route::put('/leave-types/{id}', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'updateLeaveType']);
    Route::post('/leave-types/assign', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'assignLeaveType']);
    Route::get('/leave-requests', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'index']);
    Route::post('/leave-requests', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'store']);
    Route::post('/leave-requests/{id}/approve', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'approve']);
    Route::post('/leave-requests/{id}/reject', [\App\Http\Controllers\Api\ApiLeaveRequestController::class, 'reject']);
    Route::get('/staff-advances', [\App\Http\Controllers\Api\ApiStaffAdvanceController::class, 'index']);
    Route::post('/staff-advances', [\App\Http\Controllers\Api\ApiStaffAdvanceController::class, 'store']);
    Route::get('/staff-advances/{id}', [\App\Http\Controllers\Api\ApiStaffAdvanceController::class, 'show']);
    Route::post('/staff-advances/{id}/approve', [\App\Http\Controllers\Api\ApiStaffAdvanceController::class, 'approve']);
    Route::post('/staff-advances/{id}/reject', [\App\Http\Controllers\Api\ApiStaffAdvanceController::class, 'reject']);
    Route::get('/library/books', [\App\Http\Controllers\Api\ApiLibraryController::class, 'index']);
    Route::get('/library/borrowings', [\App\Http\Controllers\Api\ApiLibraryController::class, 'borrowings']);
    Route::post('/library/borrowings', [\App\Http\Controllers\Api\ApiLibraryController::class, 'issue']);
    Route::post('/library/borrowings/{id}/return', [\App\Http\Controllers\Api\ApiLibraryController::class, 'returnBorrowing']);
    Route::post('/library/borrowings/{id}/renew', [\App\Http\Controllers\Api\ApiLibraryController::class, 'renew']);
    Route::get('/announcements', [\App\Http\Controllers\Api\ApiAnnouncementController::class, 'index']);
    Route::post('/announcements', [\App\Http\Controllers\Api\ApiAnnouncementController::class, 'store']);
    Route::get('/announcements/{id}', [\App\Http\Controllers\Api\ApiAnnouncementController::class, 'show']);
    Route::put('/announcements/{id}', [\App\Http\Controllers\Api\ApiAnnouncementController::class, 'update']);
    Route::delete('/announcements/{id}', [\App\Http\Controllers\Api\ApiAnnouncementController::class, 'destroy']);

    Route::get('/communication/templates', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'templates']);
    Route::post('/communication/templates', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'templateStore']);
    Route::get('/communication/templates/{id}', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'templateShow']);
    Route::put('/communication/templates/{id}', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'templateUpdate']);
    Route::delete('/communication/templates/{id}', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'templateDestroy']);
    Route::get('/communication/logs', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'logs']);
    Route::get('/communication/logs/{id}', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'logShow']);
    Route::get('/communication/recipients', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'recipients']);
    Route::post('/communication/sms', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'sendSms']);
    Route::post('/communication/sms/estimate', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'estimateSmsCost']);
    Route::post('/communication/whatsapp', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'sendWhatsApp']);
    Route::post('/communication/email', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'sendEmail']);
    Route::post('/communication/send-app', [\App\Http\Controllers\Api\ApiCommunicationController::class, 'sendApp']);
    Route::get('/admin/app-adoption', [\App\Http\Controllers\Api\ApiAppAdoptionController::class, 'index']);
    Route::get('/admin/app-issues', [\App\Http\Controllers\Api\ApiAppIssuesController::class, 'index']);

    Route::get('/concerns', [\App\Http\Controllers\Api\ApiConcernController::class, 'index']);
    Route::get('/concerns/staff-options', [\App\Http\Controllers\Api\ApiConcernController::class, 'staffOptions']);
    Route::post('/concerns', [\App\Http\Controllers\Api\ApiConcernController::class, 'store']);
    Route::get('/concerns/{id}', [\App\Http\Controllers\Api\ApiConcernController::class, 'show']);
    Route::put('/concerns/{id}', [\App\Http\Controllers\Api\ApiConcernController::class, 'update']);
    Route::post('/concerns/{id}/messages', [\App\Http\Controllers\Api\ApiConcernController::class, 'storeMessage']);

    // Digital diary (WhatsApp-style parent ↔ teacher ↔ admin threads)
    Route::get('/diaries', [\App\Http\Controllers\Api\ApiDiaryController::class, 'index']);
    Route::get('/diaries/students/{studentId}', [\App\Http\Controllers\Api\ApiDiaryController::class, 'showForStudent']);
    Route::post('/diaries/students/{studentId}/entries', [\App\Http\Controllers\Api\ApiDiaryController::class, 'storeEntry']);

    Route::get('/inventory/items', [\App\Http\Controllers\Api\ApiInventoryController::class, 'index']);
    Route::get('/inventory/items/{id}', [\App\Http\Controllers\Api\ApiInventoryController::class, 'show']);
    Route::post('/inventory/items/{id}/adjust', [\App\Http\Controllers\Api\ApiInventoryController::class, 'adjust']);
    Route::get('/inventory/reports/requirements', [\App\Http\Controllers\Api\ApiInventoryReportsController::class, 'requirements']);
    Route::get('/inventory/reports/receipts', [\App\Http\Controllers\Api\ApiInventoryReportsController::class, 'receipts']);
    Route::get('/requisitions', [\App\Http\Controllers\Api\ApiRequisitionController::class, 'index']);
    Route::post('/requisitions', [\App\Http\Controllers\Api\ApiRequisitionController::class, 'store']);
    Route::get('/requisitions/{id}', [\App\Http\Controllers\Api\ApiRequisitionController::class, 'show']);
    Route::post('/requisitions/{id}/approve', [\App\Http\Controllers\Api\ApiRequisitionController::class, 'approve']);
    Route::post('/requisitions/{id}/reject', [\App\Http\Controllers\Api\ApiRequisitionController::class, 'reject']);

    Route::get('/visitors', [\App\Http\Controllers\Api\ApiVisitorsController::class, 'index']);
    Route::post('/visitors', [\App\Http\Controllers\Api\ApiVisitorsController::class, 'store']);
    Route::get('/visitors/{id}', [\App\Http\Controllers\Api\ApiVisitorsController::class, 'show']);
    Route::post('/visitors/{id}/checkout', [\App\Http\Controllers\Api\ApiVisitorsController::class, 'checkout']);

    Route::get('/assets', [\App\Http\Controllers\Api\ApiFixedAssetsController::class, 'index']);
    Route::post('/assets', [\App\Http\Controllers\Api\ApiFixedAssetsController::class, 'store']);
    Route::get('/assets/{id}', [\App\Http\Controllers\Api\ApiFixedAssetsController::class, 'show']);
    Route::put('/assets/{id}', [\App\Http\Controllers\Api\ApiFixedAssetsController::class, 'update']);
    Route::post('/assets/{id}/status', [\App\Http\Controllers\Api\ApiFixedAssetsController::class, 'updateStatus']);

    Route::get('/reports/weekly', [\App\Http\Controllers\Api\ApiWeeklyReportsController::class, 'index']);
    Route::get('/reports/weekly/{type}/{id}', [\App\Http\Controllers\Api\ApiWeeklyReportsController::class, 'show']);
    Route::get('/reports/expenses/summary', [\App\Http\Controllers\Api\ApiExpenseReportsController::class, 'summary']);
    Route::get('/reports/income-statement', [\App\Http\Controllers\Api\ApiExpenseReportsController::class, 'incomeStatement']);
    Route::get('/reports/board-pack', [\App\Http\Controllers\Api\ApiBoardPackController::class, 'show']);

    Route::get('/expenses', [\App\Http\Controllers\Api\ApiExpensesController::class, 'index']);
    Route::post('/expenses', [\App\Http\Controllers\Api\ApiExpensesController::class, 'store']);
    Route::get('/expenses/{id}', [\App\Http\Controllers\Api\ApiExpensesController::class, 'show']);
    Route::post('/expenses/{id}/submit', [\App\Http\Controllers\Api\ApiExpensesController::class, 'submit']);
    Route::post('/expenses/{id}/approve', [\App\Http\Controllers\Api\ApiExpensesController::class, 'approve']);
    Route::post('/expenses/{id}/reject', [\App\Http\Controllers\Api\ApiExpensesController::class, 'reject']);
    Route::post('/expenses/{id}/pay', [\App\Http\Controllers\Api\ApiExpensesController::class, 'pay']);
    Route::post('/expenses/{id}/attachments', [\App\Http\Controllers\Api\ApiExpensesController::class, 'storeAttachment']);
    Route::delete('/expenses/{id}/attachments/{attachmentId}', [\App\Http\Controllers\Api\ApiExpensesController::class, 'destroyAttachment']);

    Route::get('/ledger/postings', [\App\Http\Controllers\Api\ApiLedgerController::class, 'postings']);
    Route::get('/ledger/trial-balance', [\App\Http\Controllers\Api\ApiLedgerController::class, 'trialBalance']);
    Route::get('/reports/balance-sheet', [\App\Http\Controllers\Api\ApiLedgerController::class, 'balanceSheet']);

    Route::get('/cbc/learning-areas', [\App\Http\Controllers\Api\ApiCbcController::class, 'learningAreas']);
    Route::get('/cbc/strands', [\App\Http\Controllers\Api\ApiCbcController::class, 'strands']);
    Route::get('/cbc/substrands', [\App\Http\Controllers\Api\ApiCbcController::class, 'substrands']);
    Route::get('/cbc/substrands/{id}', [\App\Http\Controllers\Api\ApiCbcController::class, 'substrandShow']);

    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\Api\ApiNotificationController::class, 'markAllRead']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\ApiNotificationController::class, 'unreadCount']);
    Route::get('/notifications', [\App\Http\Controllers\Api\ApiNotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\ApiNotificationController::class, 'markRead']);
    Route::post('/notifications/{id}/acknowledge', [\App\Http\Controllers\Api\ApiNotificationController::class, 'acknowledge']);
    Route::delete('/notifications/{id}', [\App\Http\Controllers\Api\ApiNotificationController::class, 'destroy']);
    Route::get('/attendance/class', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'classAttendance']);
    Route::get('/attendance/school-day', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'schoolDay']);
    Route::get('/attendance/reason-codes', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'reasonCodes']);
    Route::get('/attendance/report', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'report']);
    Route::get('/attendance/consecutive', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'consecutive']);
    Route::post('/attendance/mark', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'mark']);
    Route::post('/attendance/mark-absent', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'markAbsent']);
    Route::post('/attendance/mark-students', [\App\Http\Controllers\Api\ApiAttendanceController::class, 'markStudents']);

    // Activities (extra-curricular activity fees + swimming) — teacher attendance marking
    Route::get('/activities', [\App\Http\Controllers\Api\ApiActivityController::class, 'index']);
    Route::get('/activities/{activity}/students', [\App\Http\Controllers\Api\ApiActivityController::class, 'students']);
    Route::get('/activities/{activity}/attendance', [\App\Http\Controllers\Api\ApiActivityController::class, 'attendance']);
    Route::post('/activities/{activity}/attendance', [\App\Http\Controllers\Api\ApiActivityController::class, 'storeAttendance']);

    Route::get('/classes/{classId}/fee-clearance-roster', [ApiFeeClearanceController::class, 'classRoster']);

    Route::get('/timetables/mine', [\App\Http\Controllers\Api\ApiTimetableController::class, 'mine']);
    Route::get('/timetables/class', [\App\Http\Controllers\Api\ApiTimetableController::class, 'classGrid']);
    Route::get('/timetables/teacher/{staffId}', [\App\Http\Controllers\Api\ApiTimetableController::class, 'teacher']);
    Route::get('/timetables/student/{studentId}', [\App\Http\Controllers\Api\ApiTimetableController::class, 'student']);

    Route::get('/assignments', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'index']);
    Route::post('/assignments', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'store']);
    Route::get('/assignments/{id}/status', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'status']);
    Route::post('/assignments/{id}/complete', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'complete']);
    Route::post('/assignments/{id}/uncomplete', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'uncomplete']);
    Route::get('/assignments/{id}/diary', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'diary']);
    Route::put('/assignments/{id}', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'update']);
    Route::get('/assignments/{id}', [\App\Http\Controllers\Api\ApiHomeworkController::class, 'show']);
    Route::get('/lesson-plans', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'index']);
    Route::post('/lesson-plans', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'store']);
    Route::get('/lesson-plans/review-queue', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'reviewQueue']);
    Route::get('/lesson-plans/{id}', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'show']);
    Route::put('/lesson-plans/{id}', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'update']);
    Route::post('/lesson-plans/{id}/submit', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'submit']);
    Route::post('/lesson-plans/{id}/approve', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'approve']);
    Route::post('/lesson-plans/{id}/reject', [\App\Http\Controllers\Api\ApiLessonPlansController::class, 'reject']);

    Route::get('/speed-tests', [\App\Http\Controllers\Api\ApiSpeedTestController::class, 'index']);
    Route::post('/speed-tests', [\App\Http\Controllers\Api\ApiSpeedTestController::class, 'store']);
    Route::get('/speed-tests/{batchKey}', [\App\Http\Controllers\Api\ApiSpeedTestController::class, 'show']);
    Route::put('/speed-tests/{batchKey}/marks', [\App\Http\Controllers\Api\ApiSpeedTestController::class, 'saveMarks']);

    Route::get('/exams', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'exams']);
    Route::get('/academic-context', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'academicContext']);
    Route::get('/exam-sessions', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'examSessions']);
    Route::get('/exams/{id}/marking-options', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'examMarkingOptions']);
    Route::get('/exams/{id}', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'showExam']);
    Route::get('/marks', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'marks']);
    Route::post('/exam-marks/batch', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'batchMarks']);
    Route::get('/exams/{exam}/mark-entry-audit', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'examMarkEntryAudit']);
    Route::post('/exam-marks/{exam}/submit', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'submitExamMarks']);
    Route::get('/marks/matrix/context', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'marksMatrixContext']);
    Route::get('/marks/matrix', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'marksMatrix']);
    Route::post('/exam-marks/matrix/batch', [\App\Http\Controllers\Api\ApiAcademicsController::class, 'batchMarksMatrix']);

    // Exam Reports & Analysis
    Route::get('/reports/exams/class-sheet', [ApiExamReportsController::class, 'classSheet']);
    Route::get('/reports/exams/teacher-performance', [ApiExamReportsController::class, 'teacherPerformance']);
    Route::get('/reports/exams/subject-performance', [ApiExamReportsController::class, 'subjectPerformance']);
    Route::get('/reports/exams/student-insights', [ApiExamReportsController::class, 'studentInsights']);
    Route::get('/reports/exams/trends', [ApiExamReportsController::class, 'trends']);
    Route::get('/reports/exams/insights', [ApiExamReportsController::class, 'insights']);
    Route::get('/reports/exams/mastery-profile', [ApiExamReportsController::class, 'masteryProfile']);
    Route::get('/reports/exams/my-teaching-scope', [ApiExamReportsController::class, 'myTeachingScope']);
    Route::get('/reports/exams/my-subject-analysis', [ApiExamReportsController::class, 'mySubjectAnalysis']);
    Route::get('/reports/exams/export/class-sheet.xlsx', [ApiExamReportsController::class, 'exportClassSheet']);
    Route::get('/reports/exams/export/term-workbook.xlsx', [ApiExamReportsController::class, 'exportTermWorkbook']);

    Route::prefix('senior-teacher')->group(function () {
        Route::get('/supervised-classrooms', [ApiSeniorTeacherController::class, 'supervisedClassrooms']);
        Route::get('/supervised-staff', [ApiSeniorTeacherController::class, 'supervisedStaff']);
        Route::get('/fee-balances', [ApiSeniorTeacherController::class, 'feeBalances']);
        Route::get('/fee-clearances/pending', [ApiSeniorTeacherController::class, 'pendingFeeClearances']);
        Route::get('/students', [ApiSeniorTeacherController::class, 'supervisedStudents']);
    });

    Route::prefix('teacher/requirements')->group(function () {
        Route::get('/students', [\App\Http\Controllers\Api\ApiTeacherRequirementsController::class, 'students']);
        Route::get('/students/{student}/templates', [\App\Http\Controllers\Api\ApiTeacherRequirementsController::class, 'templatesForStudent']);
        Route::post('/collect', [\App\Http\Controllers\Api\ApiTeacherRequirementsController::class, 'collect']);
    });

    Route::prefix('teacher/transport')->group(function () {
        Route::get('/students', [\App\Http\Controllers\Api\ApiTeacherTransportController::class, 'students']);
        Route::get('/vehicles', [\App\Http\Controllers\Api\ApiTeacherTransportController::class, 'vehicles']);
        Route::post('/pickups', [\App\Http\Controllers\Api\ApiTeacherTransportController::class, 'markCollectedByParent']);
        Route::delete('/pickups/{pickupId}', [\App\Http\Controllers\Api\ApiTeacherTransportController::class, 'cancelPickup']);
        Route::post('/reassign', [\App\Http\Controllers\Api\ApiTeacherTransportController::class, 'temporaryReassignment']);
    });

    Route::prefix('academic-reports')->group(function () {
        // Template builder (Super Admin / Admin / Academic Admin / Senior Teacher)
        Route::get('/templates', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'templates']);
        Route::post('/templates', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'storeTemplate']);
        Route::put('/templates/{template}', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'updateTemplate']);
        Route::post('/templates/{template}/publish', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'publish']);

        // Mobile fill
        Route::get('/assigned', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'assigned']);
        Route::get('/templates/{template}', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'showTemplate']);
        Route::post('/submissions', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'submit']);
        Route::post('/submissions/{submission}/questions/{question}/file', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'uploadFile']);

        // View submissions (managers)
        Route::get('/submissions', [\App\Http\Controllers\Api\ApiAcademicReportsController::class, 'submissions']);
    });

    Route::prefix('feedback')->group(function () {
        Route::get('/template', [\App\Http\Controllers\Api\ApiFeedbackController::class, 'template']);
        Route::post('/submit', [\App\Http\Controllers\Api\ApiFeedbackController::class, 'submit']);
        Route::post('/submissions/{submission}/questions/{question}/file', [\App\Http\Controllers\Api\ApiFeedbackController::class, 'uploadFile']);
    });

    Route::get('/driver/trips', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'index']);
    Route::get('/driver/trips/{trip}', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'show']);
    Route::post('/driver/trips/{trip}/start', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'start']);
    Route::post('/driver/trips/{trip}/stop', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'stop']);
    Route::get('/driver/trips/{trip}/boarding', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'boarding']);
    Route::post('/driver/trips/{trip}/boarding', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'markBoarding']);
    Route::post('/driver/trips/{trip}/location', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'pingLocation']);
    Route::get('/driver/vehicle', [\App\Http\Controllers\Api\ApiDriverTransportController::class, 'vehicle']);

    Route::get('/driver/trips/{trip}/stops', [\App\Http\Controllers\Api\ApiStudentTransportStopController::class, 'forTrip']);
    Route::post('/driver/trips/{trip}/stops', [\App\Http\Controllers\Api\ApiStudentTransportStopController::class, 'mark']);
    Route::get('/transport/students/{studentId}/stops', [\App\Http\Controllers\Api\ApiStudentTransportStopController::class, 'forStudent']);
    Route::get('/transport/trips/{trip}/stops', [\App\Http\Controllers\Api\ApiStudentTransportStopController::class, 'forTrip']);
    Route::post('/transport/trips/{trip}/stops', [\App\Http\Controllers\Api\ApiStudentTransportStopController::class, 'mark']);

    Route::get('/transport/live/students/{studentId}', [\App\Http\Controllers\Api\ApiTransportTrackingController::class, 'liveForStudent']);
    Route::get('/transport/live/fleet', [\App\Http\Controllers\Api\ApiTransportTrackingController::class, 'liveFleet']);
    Route::get('/transport/live/trips/{trip}', [\App\Http\Controllers\Api\ApiTransportTrackingController::class, 'activeRunForTrip']);

    Route::get('/report-cards', [\App\Http\Controllers\Api\ApiReportCardController::class, 'index']);
    Route::get('/report-cards/{id}', [\App\Http\Controllers\Api\ApiReportCardController::class, 'show']);

    Route::prefix('settings')->group(function () {
        $hub = \App\Http\Controllers\Api\ApiSettingsHubController::class;
        Route::get('/school', [$hub, 'school']);
        Route::get('/academic-years', [$hub, 'academicYears']);
        Route::get('/terms', [$hub, 'terms']);
        Route::get('/classes', [$hub, 'classes']);
        Route::get('/classes/{classId}/streams', [$hub, 'streams']);
        Route::get('/subjects', [$hub, 'subjects']);
        Route::get('/grading', [$hub, 'gradingSchemes']);
        Route::get('/roles', [$hub, 'roles']);
    });
});
