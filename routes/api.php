<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Simplified authentication endpoints
Route::post('auth/login', [AuthController::class, 'login']);
Route::post('auth/basic-info', [AuthController::class, 'basicInfo']);
Route::post('auth/email-password', [AuthController::class, 'emailPassword']);
Route::post('auth/learning-objectives', [AuthController::class, 'learningObjectives'])->middleware('auth:sanctum');

// Email verification endpoints
Route::post('auth/resend-verification-code', [AuthController::class, 'resendVerificationCode'])->middleware('throttle:5,1');
Route::post('auth/verify-email', [AuthController::class, 'verifyEmail'])->middleware('throttle:6,1');

// User profile endpoints (authenticated)
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('user', [UserController::class, 'show']);
});
