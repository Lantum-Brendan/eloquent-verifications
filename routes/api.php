<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\Verifications\Http\Controllers\VerificationController;

Route::apiResource('verifications', VerificationController::class);

// State transitions.
Route::post('verifications/{verification}/approve', [VerificationController::class, 'approve']);
Route::post('verifications/{verification}/reject', [VerificationController::class, 'reject']);
Route::post('verifications/{verification}/reset', [VerificationController::class, 'reset']);
