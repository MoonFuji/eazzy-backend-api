<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);
Route::post('email/verify', [AuthController::class, 'verifyEmail'])->middleware('throttle:6,1');
Route::post('email/resend', [AuthController::class, 'resendVerificationCode'])->middleware('throttle:5,1');
Route::post('password/forgot', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
Route::post('password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

// Profile endpoints (authenticated)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('user', [UserController::class, 'show']);
    Route::post('profile/basic-info', [UserController::class, 'setBasicInfo']);
    Route::post('profile/email-password', [UserController::class, 'setEmailPassword']);
    Route::post('profile/phone-language', [UserController::class, 'setPhoneLanguage']);
    Route::post('profile/learning-objectives', [UserController::class, 'setLearningObjectives']);
    Route::get('profile/learning-objectives', [UserController::class, 'getLearningObjectives']);
});
