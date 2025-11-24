<?php

use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\LessonResourceController as AdminLessonResourceController;
use App\Http\Controllers\Admin\LessonVideoController;
use App\Http\Controllers\Admin\ModuleController as AdminModuleController;
use App\Http\Controllers\Admin\QuizController as AdminQuizController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Catalog\LessonController as CatalogLessonController;
use App\Http\Controllers\Catalog\ModuleController as CatalogModuleController;
use App\Http\Controllers\LessonDownloadController;
use App\Http\Controllers\LessonManifestController;
use App\Http\Controllers\LessonSegmentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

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
        Route::apiResource('modules', AdminModuleController::class)
            ->parameters(['modules' => 'module'])
            ->names('admin.modules');

        Route::apiResource('modules.lessons', AdminLessonController::class)
            ->parameters(['modules' => 'module', 'lessons' => 'lesson'])
            ->names('admin.modules.lessons')
            ->shallow();

        Route::apiResource('lessons.resources', AdminLessonResourceController::class)
            ->parameters(['lessons' => 'lesson', 'resources' => 'lesson_resource'])
            ->names('admin.lessons.resources')
            ->shallow();

        Route::post('lessons/{lesson}/video', [LessonVideoController::class, 'store'])
            ->name('admin.lessons.video.store');

        // Quiz endpoints
        Route::post('quizzes', [AdminQuizController::class, 'store'])->name('admin.quizzes.store');
        Route::patch('quizzes/{quiz}', [AdminQuizController::class, 'update'])->name('admin.quizzes.update');
        Route::get('quizzes/{quiz}', [AdminQuizController::class, 'show'])->name('admin.quizzes.show');
        Route::delete('quizzes/{quiz}', [AdminQuizController::class, 'destroy'])->name('admin.quizzes.destroy');
        Route::post('quizzes/{quiz}/questions', [AdminQuizController::class, 'storeQuestion'])->name('admin.quizzes.questions.store');
        Route::patch('questions/{question}', [AdminQuizController::class, 'updateQuestion'])->name('admin.quizzes.questions.update');
        Route::delete('questions/{question}', [AdminQuizController::class, 'destroyQuestion'])->name('admin.quizzes.questions.destroy');
    });
