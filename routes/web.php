<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Define login route for auth middleware compatibility
Route::get('/login', function () {
    return response()->json(['message' => 'API authentication required. Use /api/login endpoint.'], 401);
})->name('login');
