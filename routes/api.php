<?php

use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\LessonResourceController as AdminLessonResourceController;
use App\Http\Controllers\Admin\ModuleController as AdminModuleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Catalog\LessonController as CatalogLessonController;
use App\Http\Controllers\Catalog\ModuleController as CatalogModuleController;
use App\Http\Controllers\PaymentController;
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
    });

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
    });
