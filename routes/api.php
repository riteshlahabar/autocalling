<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CallStatusController;
use App\Http\Controllers\Api\DialerStatsController;
use App\Http\Controllers\Api\CallResultController;
use App\Http\Controllers\Api\CallsController;
use App\Http\Controllers\Api\DialerApiController;

// Public endpoints
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/admin/login', [AuthController::class, 'adminLogin']);

// Protected endpoints
Route::middleware('auth:sanctum')->group(function () {
    
    // User info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Authentication
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/admin/logout', [AuthController::class, 'adminLogout']);
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // Dialer endpoints
    Route::get('/dial/next', [DialerApiController::class, 'nextNumber']);
    Route::post('/dial/result', [DialerApiController::class, 'reportResult']);
    Route::get('/callhistory', [DialerApiController::class, 'callhistory']);
    Route::patch('/callhistory/{rawData}/notes', [DialerApiController::class, 'updateHistoryNotes']);
    Route::get('/sheets/rows/assigned', [DialerApiController::class, 'sheetRowsAssigned']);

    // Call Statuses Management (Dynamic)
    Route::get('/call-statuses', [CallStatusController::class, 'index']);

    // Call status
    Route::post('/calls/status', [CallStatusController::class, 'submit']);

    // Daily stats
    Route::get('/dialer/daily-stats', [DialerStatsController::class, 'today']);

   // Admin / reports
Route::get('/reports/call-results/daily', [CallResultController::class, 'daily']);

// Flutter dialer screen
Route::get('/dialer/today-summary', [CallResultController::class, 'today']);

    // Calls management
    Route::get('/calls', [CallsController::class, 'index']);
    Route::get('/calls/stats', [CallsController::class, 'stats']);
}); 
