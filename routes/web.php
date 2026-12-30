<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Callers\CallersController;
use App\Http\Controllers\Spreadsheet\SpreadsheetsController;
use App\Http\Controllers\Spreadsheet\GooglePickerController;
use App\Http\Controllers\CallReports\CallHistoryController;
use App\Http\Controllers\RawData\RawDataController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public routes (no auth required)
Route::get('/', [LoginController::class, 'create'])->name('login');
Route::get('/login', [LoginController::class, 'create'])->name('login.page');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

// Authenticated routes
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Callers (CRUD)
    Route::resource('/callers', CallersController::class); 
    
    
    
    
    // ✅ SPREADSHEETS - SIMPLIFIED (Single table raw_data)
    Route::get('/spreadsheets', [SpreadsheetsController::class, 'index'])->name('spreadsheets.index');
    Route::post('/spreadsheets', [SpreadsheetsController::class, 'store'])->name('spreadsheets.store');
    
    // ✅ Bulk assign (optional)
    Route::post('/spreadsheets/bulk-store', [SpreadsheetsController::class, 'bulkStore'])->name('spreadsheets.bulk-store');
    
    // ✅ Fetch tabs (AJAX)
    Route::post('/spreadsheets/fetch-tabs', [SpreadsheetsController::class, 'fetchTabs'])->name('spreadsheets.fetch-tabs');
    
    Route::get('/rawdata', [RawDataController::class, 'index'])->name('rawdata.index');
    
    // Google Picker (list spreadsheets + tabs)
    Route::get('/google/spreadsheets', [GooglePickerController::class, 'listSpreadsheets'])->name('google.spreadsheets');
    Route::get('/google/spreadsheets/{spreadsheetId}/tabs', [GooglePickerController::class, 'listTabs'])->name('google.spreadsheet.tabs');
    
    // Call History Reports
    Route::get('/reports/call-history', [CallHistoryController::class, 'index'])->name('reports.call-history');
});
