<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeviceSessionController as AdminDeviceSessionController;
use App\Http\Controllers\Admin\EnrollmentController as AdminEnrollmentController;
use App\Http\Controllers\Admin\LessonAssetController as AdminLessonAssetController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\LessonResourceController as AdminLessonResourceController;
use App\Http\Controllers\Admin\LessonVideoController;
use App\Http\Controllers\Admin\ModuleController as AdminModuleController;
use App\Http\Controllers\Admin\OfferController as AdminOfferController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProfessorController as AdminProfessorController;
use App\Http\Controllers\Admin\QuizAttemptController as AdminQuizAttemptController;
use App\Http\Controllers\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\Admin\QuizOptionController as AdminQuizOptionController;
use App\Http\Controllers\Admin\StudentDownloadController as AdminStudentDownloadController;
use App\Http\Controllers\Admin\StudentProgressController as AdminStudentProgressController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Catalog\LessonController as CatalogLessonController;
use App\Http\Controllers\Catalog\ModuleController as CatalogModuleController;
use App\Http\Controllers\LessonDownloadController;
use App\Http\Controllers\LessonManifestController;
use App\Http\Controllers\LessonResourceController;
use App\Http\Controllers\LessonSegmentController;
use App\Http\Controllers\LessonThumbnailController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Professor\DashboardController as ProfessorDashboardController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Health check endpoint (no authentication required)
Route::get('health', function () {
    return response()->json(['status' => 'ok', 'timestamp' => now()->toIso8601String()], 200);
})->name('health');

// Simplified authentication endpoints
Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/basic-info', [AuthController::class, 'basicInfo']);
Route::post('auth/email-password', [AuthController::class, 'emailPassword']);
Route::post('auth/learning-objectives', [AuthController::class, 'learningObjectives'])->middleware(['auth:sanctum', 'device.session']);

// Email verification endpoints
Route::post('auth/resend-verification-code', [AuthController::class, 'resendVerificationCode'])->middleware('throttle:5,1');
Route::post('auth/verify-email', [AuthController::class, 'verifyEmail'])->middleware('throttle:6,1');

// User profile endpoints (authenticated)
Route::middleware(['auth:sanctum', 'device.session'])->group(function () {
    Route::get('user', [UserController::class, 'show']);

    Route::prefix('catalog')->group(function (): void {
        Route::get('modules', [CatalogModuleController::class, 'index'])->name('catalog.modules.index');
        Route::get('my-modules', [CatalogModuleController::class, 'myModules'])->name('catalog.modules.mine');
        Route::get('modules/recent', [CatalogModuleController::class, 'recent'])->name('catalog.modules.recent');
        Route::get('modules/{module}/offers', [CatalogModuleController::class, 'offers'])->name('catalog.modules.offers');
        Route::get('modules/{module}', [CatalogModuleController::class, 'show'])->name('catalog.modules.show');
        Route::get('lessons/{lesson}', [CatalogLessonController::class, 'show'])->name('catalog.lessons.show');
        Route::get('lessons/{lesson}/quiz', [CatalogLessonController::class, 'getQuiz'])->name('catalog.lessons.quiz');
    });

    Route::post('lessons/{lesson}/license', [LessonDownloadController::class, 'issueLicense'])
        ->middleware('throttle:10,1')
        ->name('lessons.license');
    Route::get('lessons/{lesson}/manifest', [LessonManifestController::class, 'show'])
        ->middleware('throttle:60,1')
        ->name('lessons.manifest.show');
    Route::get('lessons/{lesson}/segments/{segment}', [LessonSegmentController::class, 'show'])
        ->where('segment', 'segment_\d+\.ts')
        ->middleware('throttle:120,1')
        ->name('lessons.segments.show');

    Route::post('lessons/{lesson}/downloads/complete', [LessonDownloadController::class, 'complete'])
        ->middleware('throttle:30,1')
        ->name('lessons.downloads.complete');

    // Lesson thumbnail endpoints
    Route::get('lessons/{lesson}/thumbnail', [LessonThumbnailController::class, 'getThumbnailUrl'])
        ->middleware('throttle:30,1')
        ->name('lessons.thumbnail.url');
    Route::get('lessons/{lesson}/thumbnail/stream', [LessonThumbnailController::class, 'stream'])
        ->middleware('throttle:60,1')
        ->name('lessons.thumbnail.stream');
    Route::get('lessons/{lesson}/thumbnail/download', [LessonThumbnailController::class, 'download'])
        ->middleware('throttle:30,1')
        ->name('lessons.thumbnail.download');

    // Lesson resources (for students to download PDFs, images, etc.)
    Route::get('lessons/{lesson}/resources', [LessonResourceController::class, 'index'])
        ->name('lessons.resources.index');
    Route::get('resources/{resource}', [LessonResourceController::class, 'show'])
        ->name('resources.show');
    Route::get('resources/{resource}/download-url', [LessonResourceController::class, 'getDownloadUrl'])
        ->middleware('throttle:30,1')
        ->name('resources.download-url');
    Route::get('resources/{resource}/download', [LessonResourceController::class, 'download'])
        ->middleware('throttle:30,1')
        ->name('resources.download');
    Route::get('resources/{resource}/stream', [LessonResourceController::class, 'stream'])
        ->middleware('throttle:60,1')
        ->name('resources.stream');

    // Quiz endpoints
    Route::post('quizzes/{quiz}/attempts', [QuizController::class, 'startAttempt'])->name('quizzes.attempts.start');
    Route::post('quizzes/{quiz}/attempts/{attempt}/answers', [QuizController::class, 'submitAnswer'])->name('quizzes.answers.submit');
    Route::post('quizzes/{quiz}/attempts/{attempt}/complete', [QuizController::class, 'completeAttempt'])->name('quizzes.attempts.complete');
    Route::get('quizzes/{quiz}/attempts/history', [QuizController::class, 'history'])->name('quizzes.attempts.history');

    // Development mock payment endpoint
    Route::post('payments/mock-success', [PaymentController::class, 'mockSuccess'])->name('payments.mock-success');
});

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'device.session', 'admin.only'])
    ->group(function (): void {
        // Dashboard
        Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('dashboard/activity', [AdminDashboardController::class, 'recentActivity'])->name('admin.dashboard.activity');
        Route::get('dashboard/trends', [AdminDashboardController::class, 'trends'])->name('admin.dashboard.trends');
        Route::get('dashboard/top-content', [AdminDashboardController::class, 'topContent'])->name('admin.dashboard.top-content');

        // Users management
        Route::apiResource('users', AdminUserController::class)->names('admin.users');
        Route::post('users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('admin.users.toggle-active');
        Route::post('users/{user}/revoke-sessions', [AdminUserController::class, 'revokeAllSessions'])->name('admin.users.revoke-sessions');
        Route::get('users/{user}/enrollments', [AdminEnrollmentController::class, 'userEnrollments'])->name('admin.users.enrollments');
        Route::get('users/{user}/progress', [AdminStudentProgressController::class, 'userProgress'])->name('admin.users.progress');
        Route::get('users/{user}/downloads', [AdminStudentDownloadController::class, 'userDownloads'])->name('admin.users.downloads');
        Route::post('users/{user}/downloads/revoke', [AdminStudentDownloadController::class, 'revokeUserDownloads'])->name('admin.users.downloads.revoke');
        Route::get('users/{user}/sessions', [AdminDeviceSessionController::class, 'userSessions'])->name('admin.users.sessions');
        Route::post('users/{user}/sessions/revoke', [AdminDeviceSessionController::class, 'revokeUserSessions'])->name('admin.users.sessions.revoke');
        Route::get('users/{user}/activity-logs', [AdminActivityLogController::class, 'userLogs'])->name('admin.users.activity-logs');
        Route::get('users/{user}/quiz-attempts', [AdminQuizAttemptController::class, 'studentAttempts'])->name('admin.users.quiz-attempts');
        Route::delete('users/{user}/modules/{module}/progress', [AdminStudentProgressController::class, 'resetProgress'])->name('admin.users.progress.reset');
        Route::delete('users/{user}/quizzes/{quiz}/attempts', [AdminQuizAttemptController::class, 'resetStudentAttempts'])->name('admin.users.quiz-attempts.reset');

        // Professors management
        Route::get('professors/list', [AdminProfessorController::class, 'list'])->name('admin.professors.list');
        Route::get('professors/stats', [AdminProfessorController::class, 'stats'])->name('admin.professors.stats');
        Route::apiResource('professors', AdminProfessorController::class)
            ->parameters(['professors' => 'professor'])
            ->names('admin.professors');
        Route::post('professors/{professor}/toggle-active', [AdminProfessorController::class, 'toggleActive'])->name('admin.professors.toggle-active');
        Route::get('professors/{professor}/modules', [AdminProfessorController::class, 'modules'])->name('admin.professors.modules');
        Route::post('professors/{professor}/modules/assign', [AdminProfessorController::class, 'assignModule'])->name('admin.professors.modules.assign');
        Route::delete('professors/{professor}/modules/{module}', [AdminProfessorController::class, 'unassignModule'])->name('admin.professors.modules.unassign');
        Route::post('professors/{professor}/modules/transfer', [AdminProfessorController::class, 'transferModules'])->name('admin.professors.modules.transfer');

        // Offers management
        Route::apiResource('offers', AdminOfferController::class)->names('admin.offers');
        Route::post('offers/{offer}/modules/attach', [AdminOfferController::class, 'attachModules'])->name('admin.offers.modules.attach');
        Route::post('offers/{offer}/modules/detach', [AdminOfferController::class, 'detachModules'])->name('admin.offers.modules.detach');

        // Modules management
        Route::apiResource('modules', AdminModuleController::class)
            ->parameters(['modules' => 'module'])
            ->names('admin.modules');
        Route::get('modules/{module}/enrollments', [AdminEnrollmentController::class, 'moduleEnrollments'])->name('admin.modules.enrollments');
        Route::get('modules/{module}/progress', [AdminStudentProgressController::class, 'moduleProgress'])->name('admin.modules.progress');

        // Lessons management
        Route::apiResource('modules.lessons', AdminLessonController::class)
            ->parameters(['modules' => 'module', 'lessons' => 'lesson'])
            ->names('admin.modules.lessons')
            ->shallow();
        Route::get('lessons/{lesson}/progress', [AdminStudentProgressController::class, 'lessonProgress'])->name('admin.lessons.progress');
        Route::get('lessons/{lesson}/downloads', [AdminStudentDownloadController::class, 'lessonDownloads'])->name('admin.lessons.downloads');
        Route::get('lessons/{lesson}/asset', [AdminLessonAssetController::class, 'lessonAsset'])->name('admin.lessons.asset');

        // Lesson resources management
        Route::apiResource('lessons.resources', AdminLessonResourceController::class)
            ->parameters(['lessons' => 'lesson', 'resources' => 'lesson_resource'])
            ->names('admin.lessons.resources')
            ->shallow();
        Route::post('lessons/{lesson}/resources/upload', [AdminLessonResourceController::class, 'upload'])
            ->name('admin.lessons.resources.upload');
        Route::post('lessons/{lesson}/resources/reorder', [AdminLessonResourceController::class, 'reorder'])
            ->name('admin.lessons.resources.reorder');
        Route::post('resources/{lesson_resource}/replace-file', [AdminLessonResourceController::class, 'replaceFile'])
            ->name('admin.resources.replace-file');

        // Lesson video upload
        Route::post('lessons/{lesson}/video', [LessonVideoController::class, 'store'])
            ->name('admin.lessons.video.store');
        Route::post('lessons/{lesson}/thumbnail', [LessonVideoController::class, 'uploadThumbnail'])
            ->name('admin.lessons.thumbnail.upload');

        // Lesson assets management
        Route::get('lesson-assets', [AdminLessonAssetController::class, 'index'])->name('admin.lesson-assets.index');
        Route::get('lesson-assets/stats', [AdminLessonAssetController::class, 'stats'])->name('admin.lesson-assets.stats');
        Route::get('lesson-assets/failed', [AdminLessonAssetController::class, 'failedAssets'])->name('admin.lesson-assets.failed');
        Route::get('lesson-assets/pending', [AdminLessonAssetController::class, 'pendingAssets'])->name('admin.lesson-assets.pending');
        Route::get('lesson-assets/{lessonAsset}', [AdminLessonAssetController::class, 'show'])->name('admin.lesson-assets.show');
        Route::patch('lesson-assets/{lessonAsset}', [AdminLessonAssetController::class, 'update'])->name('admin.lesson-assets.update');
        Route::delete('lesson-assets/{lessonAsset}', [AdminLessonAssetController::class, 'destroy'])->name('admin.lesson-assets.destroy');
        Route::post('lesson-assets/{lessonAsset}/retranscode', [AdminLessonAssetController::class, 'retranscode'])->name('admin.lesson-assets.retranscode');

        // Quiz management
        Route::get('lessons/{lesson}/quiz', [AdminQuizController::class, 'lessonQuiz'])->name('admin.lessons.quiz');
        Route::post('quizzes', [AdminQuizController::class, 'store'])->name('admin.quizzes.store');
        Route::patch('quizzes/{quiz}', [AdminQuizController::class, 'update'])->name('admin.quizzes.update');
        Route::get('quizzes/{quiz}', [AdminQuizController::class, 'show'])->name('admin.quizzes.show');
        Route::delete('quizzes/{quiz}', [AdminQuizController::class, 'destroy'])->name('admin.quizzes.destroy');
        Route::get('quizzes/{quiz}/attempts', [AdminQuizAttemptController::class, 'quizAttempts'])->name('admin.quizzes.attempts');
        Route::get('quizzes/{quiz}/stats', [AdminQuizAttemptController::class, 'quizStats'])->name('admin.quizzes.stats');

        // Quiz questions management
        Route::post('quizzes/{quiz}/questions', [AdminQuizController::class, 'storeQuestion'])->name('admin.quizzes.questions.store');
        Route::patch('questions/{question}', [AdminQuizController::class, 'updateQuestion'])->name('admin.quizzes.questions.update');
        Route::delete('questions/{question}', [AdminQuizController::class, 'destroyQuestion'])->name('admin.quizzes.questions.destroy');

        // Quiz options management
        Route::get('questions/{question}/options', [AdminQuizOptionController::class, 'index'])->name('admin.questions.options.index');
        Route::post('questions/{question}/options', [AdminQuizOptionController::class, 'store'])->name('admin.questions.options.store');
        Route::post('questions/{question}/options/bulk', [AdminQuizOptionController::class, 'bulkCreate'])->name('admin.questions.options.bulk');
        Route::post('questions/{question}/options/reorder', [AdminQuizOptionController::class, 'reorder'])->name('admin.questions.options.reorder');
        Route::get('options/{option}', [AdminQuizOptionController::class, 'show'])->name('admin.options.show');
        Route::patch('options/{option}', [AdminQuizOptionController::class, 'update'])->name('admin.options.update');
        Route::delete('options/{option}', [AdminQuizOptionController::class, 'destroy'])->name('admin.options.destroy');

        // Quiz attempts management
        Route::get('quiz-attempts', [AdminQuizAttemptController::class, 'index'])->name('admin.quiz-attempts.index');
        Route::get('quiz-attempts/stats', [AdminQuizAttemptController::class, 'stats'])->name('admin.quiz-attempts.stats');
        Route::get('quiz-attempts/{quizAttempt}', [AdminQuizAttemptController::class, 'show'])->name('admin.quiz-attempts.show');
        Route::patch('quiz-attempts/{quizAttempt}', [AdminQuizAttemptController::class, 'update'])->name('admin.quiz-attempts.update');
        Route::delete('quiz-attempts/{quizAttempt}', [AdminQuizAttemptController::class, 'destroy'])->name('admin.quiz-attempts.destroy');

        // Enrollments management
        Route::get('enrollments', [AdminEnrollmentController::class, 'index'])->name('admin.enrollments.index');
        Route::post('enrollments', [AdminEnrollmentController::class, 'store'])->name('admin.enrollments.store');
        Route::post('enrollments/bulk', [AdminEnrollmentController::class, 'bulkEnroll'])->name('admin.enrollments.bulk');
        Route::get('enrollments/{enrollment}', [AdminEnrollmentController::class, 'show'])->name('admin.enrollments.show');
        Route::patch('enrollments/{enrollment}', [AdminEnrollmentController::class, 'update'])->name('admin.enrollments.update');
        Route::delete('enrollments/{enrollment}', [AdminEnrollmentController::class, 'destroy'])->name('admin.enrollments.destroy');

        // Payments management
        Route::get('payments', [AdminPaymentController::class, 'index'])->name('admin.payments.index');
        Route::get('payments/stats', [AdminPaymentController::class, 'stats'])->name('admin.payments.stats');
        Route::post('payments', [AdminPaymentController::class, 'store'])->name('admin.payments.store');
        Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])->name('admin.payments.show');
        Route::patch('payments/{payment}', [AdminPaymentController::class, 'update'])->name('admin.payments.update');
        Route::delete('payments/{payment}', [AdminPaymentController::class, 'destroy'])->name('admin.payments.destroy');

        // Device sessions management
        Route::get('device-sessions', [AdminDeviceSessionController::class, 'index'])->name('admin.device-sessions.index');
        Route::get('device-sessions/stats', [AdminDeviceSessionController::class, 'stats'])->name('admin.device-sessions.stats');
        Route::get('device-sessions/{deviceSession}', [AdminDeviceSessionController::class, 'show'])->name('admin.device-sessions.show');
        Route::post('device-sessions/{deviceSession}/revoke', [AdminDeviceSessionController::class, 'revoke'])->name('admin.device-sessions.revoke');
        Route::post('device-sessions/bulk-revoke', [AdminDeviceSessionController::class, 'bulkRevoke'])->name('admin.device-sessions.bulk-revoke');
        Route::delete('device-sessions/{deviceSession}', [AdminDeviceSessionController::class, 'destroy'])->name('admin.device-sessions.destroy');

        // Activity logs
        Route::get('activity-logs', [AdminActivityLogController::class, 'index'])->name('admin.activity-logs.index');
        Route::get('activity-logs/actions', [AdminActivityLogController::class, 'actions'])->name('admin.activity-logs.actions');
        Route::get('activity-logs/subject-types', [AdminActivityLogController::class, 'subjectTypes'])->name('admin.activity-logs.subject-types');
        Route::get('activity-logs/stats', [AdminActivityLogController::class, 'stats'])->name('admin.activity-logs.stats');
        Route::get('activity-logs/{activityLog}', [AdminActivityLogController::class, 'show'])->name('admin.activity-logs.show');

        // Student progress management
        Route::get('student-progress', [AdminStudentProgressController::class, 'index'])->name('admin.student-progress.index');
        Route::get('student-progress/stats', [AdminStudentProgressController::class, 'stats'])->name('admin.student-progress.stats');
        Route::get('student-progress/{studentProgress}', [AdminStudentProgressController::class, 'show'])->name('admin.student-progress.show');
        Route::patch('student-progress/{studentProgress}', [AdminStudentProgressController::class, 'update'])->name('admin.student-progress.update');
        Route::delete('student-progress/{studentProgress}', [AdminStudentProgressController::class, 'destroy'])->name('admin.student-progress.destroy');

        // Student downloads management
        Route::get('student-downloads', [AdminStudentDownloadController::class, 'index'])->name('admin.student-downloads.index');
        Route::get('student-downloads/stats', [AdminStudentDownloadController::class, 'stats'])->name('admin.student-downloads.stats');
        Route::get('student-downloads/{studentDownload}', [AdminStudentDownloadController::class, 'show'])->name('admin.student-downloads.show');
        Route::post('student-downloads/{studentDownload}/revoke', [AdminStudentDownloadController::class, 'revoke'])->name('admin.student-downloads.revoke');
        Route::post('student-downloads/bulk-revoke', [AdminStudentDownloadController::class, 'bulkRevoke'])->name('admin.student-downloads.bulk-revoke');
        Route::delete('student-downloads/{studentDownload}', [AdminStudentDownloadController::class, 'destroy'])->name('admin.student-downloads.destroy');
    });

// Professor Dashboard Routes
Route::prefix('professor')
    ->middleware(['auth:sanctum', 'device.session', 'professor.only'])
    ->group(function (): void {
        // Dashboard summary
        Route::get('dashboard', [ProfessorDashboardController::class, 'summary'])->name('professor.dashboard');

        // Revenue
        Route::get('revenue/monthly', [ProfessorDashboardController::class, 'monthlyRevenue'])->name('professor.revenue.monthly');

        // Enrollment statistics
        Route::get('enrollments/stats', [ProfessorDashboardController::class, 'enrollmentStats'])->name('professor.enrollments.stats');

        // Modules
        Route::get('modules', [ProfessorDashboardController::class, 'modules'])->name('professor.modules.index');
        Route::get('modules/{module}', [ProfessorDashboardController::class, 'showModule'])->name('professor.modules.show');
    });
