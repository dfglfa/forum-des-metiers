<?php

use App\Http\Controllers\AdminConsultantParticipationController;
use App\Http\Controllers\AdminAssignmentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminEventDetailsController;
use App\Http\Controllers\AdminEventTextsController;
use App\Http\Controllers\AdminEventTitleController;
use App\Http\Controllers\AdminGraduationYearRangeController;
use App\Http\Controllers\AdminGuestAccessController;
use App\Http\Controllers\AdminEventLogoController;
use App\Http\Controllers\AdminInviteController;
use App\Http\Controllers\AdminLdapStudentsController;
use App\Http\Controllers\AdminPhaseController;
use App\Http\Controllers\AdminPhaseDatesController;
use App\Http\Controllers\AdminScheduleController;
use App\Http\Controllers\AdminSeriesController;
use App\Http\Controllers\AdminSlotOptionController;
use App\Http\Controllers\AdminSpeakerRegistrationController;
use App\Http\Controllers\AdminSpeakerHandoutsPdfController;
use App\Http\Controllers\AdminSpeakerMailController;
use App\Http\Controllers\AdminSpeakerProfilesPdfController;
use App\Http\Controllers\AdminStudentImportController;
use App\Http\Controllers\AdminConsultantExportController;
use App\Http\Controllers\AdminTagController;
use App\Http\Controllers\AdminTopicController;
use App\Http\Controllers\Auth\AcceptInvitationController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\KeycloakLoginController;
use App\Http\Controllers\Auth\GuestLoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResendVerificationController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\AppConfigController;
use App\Http\Controllers\Auth\ConsultantLoginController;
use App\Http\Controllers\Auth\StudentLoginController;
use App\Http\Controllers\ConsultantDirectoryController;
use App\Http\Controllers\ConsultantProfileController;
use App\Http\Controllers\ConsultantScheduleController;
use App\Http\Controllers\ConsultantSessionController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SlotOptionController;
use App\Http\Controllers\AdminStudentParticipationController;
use App\Http\Controllers\AdminStudentSchedulePdfController;
use App\Http\Controllers\StudentScheduleController;
use App\Http\Controllers\StudentSelectionController;
use App\Http\Controllers\StudentTagController;
use App\Http\Controllers\StudentTopicController;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\RequireStudent;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

// Public app configuration (LDAP flags, phase, limits)
Route::get('config', [AppConfigController::class, 'show']);

// Public series list (speaker profile picker + admin management page)
Route::get('series', [SeriesController::class, 'index']);

// Public slot options list (speaker session slot picker + admin management page)
Route::get('slot-options', [SlotOptionController::class, 'index']);

// Registration and email verification
Route::post('auth/register', [RegisterController::class, 'register']);
Route::post('auth/invitation/accept', [AcceptInvitationController::class, 'accept']);
Route::get('auth/email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify'])->name('verification.verify');
Route::post('auth/email/resend', [ResendVerificationController::class, 'resend']);
Route::post('auth/consultant/forgot-password', [ForgotPasswordController::class, 'sendResetLink']);

// Admin auth (email + password only — never LDAP; kept fully separate from the consultant/student
// login endpoints, which now reject admin accounts outright)
Route::prefix('auth/admin')->group(function () {
    Route::post('login', [AdminLoginController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AdminLoginController::class, 'logout']);
        Route::get('me', [AdminLoginController::class, 'me']);
    });
});

// Guest auth (password only — there is exactly one guest account). What a guest may call once
// logged in is allow-listed in the RestrictGuest middleware.
Route::prefix('auth/guest')->group(function () {
    Route::post('login', [GuestLoginController::class, 'login'])->middleware('throttle:20,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [GuestLoginController::class, 'logout']);
        Route::get('me', [GuestLoginController::class, 'me']);
    });
});

// Consultant auth (email + password, or LDAP when ldap_consultants=true)
Route::prefix('auth/consultant')->group(function () {
    Route::post('login', [ConsultantLoginController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [ConsultantLoginController::class, 'logout']);
        Route::get('me', [ConsultantLoginController::class, 'me']);
    });
});

// Speaker directory (name, picture, graduation year) — visible to every logged-in consultant, student
// and the guest
Route::get('consultant-directory', [ConsultantDirectoryController::class, 'index'])->middleware('auth:sanctum');

// Consultant profile (view + update, including photo upload)
Route::prefix('consultant')->middleware('auth:sanctum')->group(function () {
    Route::get('profile', [ConsultantProfileController::class, 'show']);
    Route::post('profile', [ConsultantProfileController::class, 'update']);
    Route::get('schedule', [ConsultantScheduleController::class, 'show']);
    Route::get('session', [ConsultantSessionController::class, 'show']);
    Route::post('session', [ConsultantSessionController::class, 'update']);
});

// Admin-only endpoints
Route::prefix('admin')->middleware(['auth:sanctum', RequireAdmin::class])->group(function () {
    Route::get('students', [AdminController::class, 'students']);
    Route::delete('students/{id}', [AdminController::class, 'destroyStudent'])->whereNumber('id');
    Route::post('students/{id}/participation', [AdminStudentParticipationController::class, 'update'])->whereNumber('id');
    Route::get('students/schedule-pdf', AdminStudentSchedulePdfController::class);
    Route::post('students/random-selections', [AdminController::class, 'assignRandomSelections']);
    Route::post('students/assignments', [AdminAssignmentController::class, 'store']);
    Route::post('students/import', [AdminStudentImportController::class, 'import']);
    Route::get('consultants', [AdminController::class, 'consultants']);
    Route::get('consultants/export', AdminConsultantExportController::class);
    Route::get('consultants/profiles-pdf', AdminSpeakerProfilesPdfController::class);
    Route::get('consultants/handouts-pdf', AdminSpeakerHandoutsPdfController::class);
    Route::get('consultants/{id}', [AdminController::class, 'consultant'])->whereNumber('id');
    Route::delete('consultants/{id}', [AdminController::class, 'destroyConsultant'])->whereNumber('id');
    Route::post('consultants/{id}/tag', [AdminTopicController::class, 'storeForConsultant'])->whereNumber('id');
    Route::post('consultants/{id}/participation', [AdminConsultantParticipationController::class, 'update'])->whereNumber('id');
    Route::get('topics', [AdminController::class, 'topics']);
    Route::get('tags', [AdminController::class, 'tags']);
    Route::get('schedule', [AdminScheduleController::class, 'show']);
    Route::put('schedule/{tag}', [AdminScheduleController::class, 'update']);
    Route::post('phase', [AdminPhaseController::class, 'update']);
    Route::post('ldap-students', [AdminLdapStudentsController::class, 'update']);
    Route::post('speaker-registration', [AdminSpeakerRegistrationController::class, 'update']);
    Route::get('guest-access', [AdminGuestAccessController::class, 'show']);
    Route::post('guest-access', [AdminGuestAccessController::class, 'update']);
    Route::post('phase-dates', [AdminPhaseDatesController::class, 'update']);
    Route::post('event-title', [AdminEventTitleController::class, 'update']);
    Route::post('event-texts', [AdminEventTextsController::class, 'update']);
    Route::post('event-details', [AdminEventDetailsController::class, 'update']);
    Route::post('event-logo', [AdminEventLogoController::class, 'update']);
    Route::delete('event-logo', [AdminEventLogoController::class, 'destroy']);
    Route::post('graduation-year-range', [AdminGraduationYearRangeController::class, 'update']);
    Route::post('invite', [AdminInviteController::class, 'invite']);
    Route::post('invite/bulk', [AdminInviteController::class, 'bulkInvite']);
    Route::get('speaker-mail/recipient-count', [AdminSpeakerMailController::class, 'recipientCount']);
    Route::post('speaker-mail', [AdminSpeakerMailController::class, 'send']);
    Route::post('series', [AdminSeriesController::class, 'store']);
    Route::put('series/{series}', [AdminSeriesController::class, 'update']);
    Route::delete('series/{series}', [AdminSeriesController::class, 'destroy']);
    Route::post('slot-options', [AdminSlotOptionController::class, 'store']);
    Route::put('slot-options/{slotOption}', [AdminSlotOptionController::class, 'update']);
    Route::delete('slot-options/{slotOption}', [AdminSlotOptionController::class, 'destroy']);
    Route::post('tags', [AdminTagController::class, 'store']);
    Route::put('tags/{tag}', [AdminTagController::class, 'update']);
    Route::delete('tags/{tag}', [AdminTagController::class, 'destroy']);
    Route::post('topics/{topic}/tag', [AdminTopicController::class, 'updateTag']);
});

// Keycloak single sign-on (students only). These are the only API routes that use a cookie session:
// it carries the OpenID Connect state across the round trip to Keycloak.
Route::prefix('auth/keycloak')
    ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class])
    ->group(function () {
        Route::get('redirect', [KeycloakLoginController::class, 'redirect']);
        Route::get('callback', [KeycloakLoginController::class, 'callback']);
        Route::post('token', [KeycloakLoginController::class, 'token']);
    });

// Student auth (via LDAP when ldap_students=true and the directory is reachable, else a local
// password fallback)
Route::prefix('auth/student')->group(function () {
    Route::post('login', [StudentLoginController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [StudentLoginController::class, 'logout']);
        Route::get('me', [StudentLoginController::class, 'me']);
    });
});

// Student topic browsing + tag selection (selection phase)
Route::prefix('student')->middleware(['auth:sanctum', RequireStudent::class])->group(function () {
    Route::get('topics', [StudentTopicController::class, 'index']);
    Route::get('tags', [StudentTagController::class, 'index']);
    Route::get('schedule', [StudentScheduleController::class, 'show']);
    Route::get('selection', [StudentSelectionController::class, 'show']);
    Route::post('selection', [StudentSelectionController::class, 'update']);
});
