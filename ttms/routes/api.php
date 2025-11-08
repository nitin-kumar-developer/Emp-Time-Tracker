<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BreakController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TimeSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Session routes
    Route::post('/session/start', [TimeSessionController::class, 'start']);
    Route::post('/session/end', [TimeSessionController::class, 'end']);

    // Break routes
    Route::post('/break/start', [BreakController::class, 'start']);
    Route::post('/break/end', [BreakController::class, 'end']);
    Route::get('/breaks/{userId}', [BreakController::class, 'index']);

    // Ticket routes
    Route::post('/tickets/create', [TicketController::class, 'create']);
    Route::post('/tickets/assign', [TicketController::class, 'assign']);
    Route::get('/tickets', [TicketController::class, 'index']);
    Route::post('/ticket/start', [TicketController::class, 'start']);
    Route::post('/ticket/stop', [TicketController::class, 'stop']);
    Route::get('/ticket/logs/{ticketId}', [TicketController::class, 'logs']);

    // Project routes
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects/create', [ProjectController::class, 'create']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
    Route::put('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);

    // Report routes
    Route::get('/reports/productivity', [ReportController::class, 'productivity']);
    Route::get('/reports/productivity/export/csv', [ReportController::class, 'exportProductivityCsv']);
    Route::get('/reports/ticket-time/export/csv', [ReportController::class, 'exportTicketTimeCsv']);

    // Analytics routes
    Route::get('/analytics/productivity-trends', [ReportController::class, 'productivityTrends']);
    Route::get('/analytics/user-utilization', [ReportController::class, 'userUtilizationAnalytics']);
    Route::get('/analytics/ticket-completion', [ReportController::class, 'ticketCompletionAnalytics']);
    Route::get('/analytics/break-patterns', [ReportController::class, 'breakPatternAnalytics']);

    // Profile routes
    Route::get('/user/profile', [AuthController::class, 'user']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/change-password', [AuthController::class, 'changePassword']);
    Route::post('/user/forgot-password', [AuthController::class, 'forgotPassword']);
});