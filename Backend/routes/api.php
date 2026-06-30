<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProctoringController;
use App\Http\Controllers\SessionExtensionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\LiveCodingController;
use App\Http\Controllers\FrontendApiController;
use App\Http\Controllers\JobPostController;

// ─── 1. Public Routes (متاحة للجميع بدون تسجيل) ──────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/login', [FrontendApiController::class, 'login']);
    Route::post('/register', [FrontendApiController::class, 'register']);
});

Route::get('/jobs', [FrontendApiController::class, 'jobs']); // لو عايز الناس تشوف الوظائف وهي مش مسجلة

// ─── 2. Protected Routes (لازم يكون فيه Token / تسجيل دخول) ───────────
    Route::get('/interviews', [FrontendApiController::class, 'interviews']);
        Route::get('/interviewer/dashboard', [FrontendApiController::class, 'interviewerDashboard']);
    Route::get('/candidates/pipeline', [FrontendApiController::class, 'candidatesPipeline']);

 Route::prefix('session')->group(function () {
        Route::post('/request-extension', [SessionExtensionController::class, 'requestExtension']);
        Route::post('/approve-extension', [SessionExtensionController::class, 'approveExtension']);
        Route::post('/reject-extension', [SessionExtensionController::class, 'rejectExtension']);
    });
      Route::prefix('live-coding')->group(function () {
        Route::post('/start', [LiveCodingController::class, 'startSession']);
        Route::post('/join', [LiveCodingController::class, 'joinSession']);
        Route::post('/sync', [LiveCodingController::class, 'syncCode']);
        Route::post('/feedback', [LiveCodingController::class, 'submitFeedback']); 
        
        Route::get('/session', [LiveCodingController::class, 'getSessionDetails']);
    });
Route::middleware('auth:sanctum')->group(function () {

    // الـ Auth Logout
    Route::post('/auth/logout', [FrontendApiController::class, 'logout']);

    // Notifications
    Route::get('/notifications/unread', [FrontendApiController::class, 'getUnreadNotifications']);
    Route::get('/notifications', [FrontendApiController::class, 'getNotifications']);
    Route::prefix('notifications')->group(function () {
        Route::get('/user', [NotificationController::class, 'getUserNotifications']);
        Route::get('/unread', [NotificationController::class, 'getUnreadNotifications']);
        Route::post('/mark-read', [NotificationController::class, 'markAsRead']);
        Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/delete', [NotificationController::class, 'deleteNotification']);
        Route::get('/audit-logs', [NotificationController::class, 'getAuditLogs']);
    });

    // Interviews & Applications
    Route::post('/interviews/reschedule', [FrontendApiController::class, 'rescheduleInterview']);
    Route::post('/apply', [FrontendApiController::class, 'applyForJob']);
    Route::post('/submit-application', [FrontendApiController::class, 'applyForJob']);
    Route::get('/my-applications', [FrontendApiController::class, 'getMyApplications']);
    
    // Dashboards & Pipeline
    Route::get('/candidate/dashboard', [FrontendApiController::class, 'candidateDashboard']);
    Route::get('/user/tokens', [FrontendApiController::class, 'getUserTokens']);

    // Assessments & Proctoring
    Route::get('/questions', [FrontendApiController::class, 'getQuestions']);
    Route::prefix('proctoring')->group(function () {
        Route::post('/start', [ProctoringController::class, 'startAssessment']);
        Route::post('/violation', [ProctoringController::class, 'logViolation']);
        Route::post('/check-timer', [ProctoringController::class, 'checkTimer']);
        Route::post('/submit', [ProctoringController::class, 'submitAssessment']);
    });

    // HR & Admin Actions (يفضل مستقبلاً تفصلهم بميدل وير للأدمن فقط)
    Route::get('/offers', [FrontendApiController::class, 'offers']);
    Route::get('/total-offers', [FrontendApiController::class, 'getTotalOffers']);
    Route::get('/candidate-feedback', [FrontendApiController::class, 'getFeedback']);
    Route::get('/onboarding-tasks', [FrontendApiController::class, 'getOnboardingTasks']);
    Route::post('/update-onboarding-task', [FrontendApiController::class, 'updateTaskStatus']);
    
    Route::get('/admin/jobs/create', [JobPostController::class, 'create']);
    Route::post('/jobs/store', [JobPostController::class, 'store']);

    // Session & Live Coding
   

  
});