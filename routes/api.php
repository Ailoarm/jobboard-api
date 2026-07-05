<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\JobListingController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

// Public job routes
Route::get('/jobs', [JobListingController::class, 'index']);
Route::get('/jobs/{jobListing}', [JobListingController::class, 'show']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/employer/jobs', [JobListingController::class, 'myJobs']);
    Route::get('/employer/jobs/{jobListing}', [JobListingController::class, 'showOwn']);
    Route::post('/jobs', [JobListingController::class, 'store']);
    Route::put('/jobs/{jobListing}', [JobListingController::class, 'update']);
    Route::delete('/jobs/{jobListing}', [JobListingController::class, 'destroy']);

    // Application routes
    Route::post('/jobs/{jobListing}/apply', [ApplicationController::class, 'store']);
    Route::get('/jobs/{jobListing}/applicants', [ApplicationController::class, 'jobApplicants']);
    Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus']);
    Route::get('/my-applications', [ApplicationController::class, 'myApplications']);
    Route::post('/profile', [ProfileController::class, 'update']);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});
