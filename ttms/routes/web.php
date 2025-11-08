<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;

Route::get('/', function () {
    return view('welcome');
});

// Authentication routes
require __DIR__.'/auth.php';

    // Dashboard routes (protected)
    Route::middleware('auth')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/breaks', [DashboardController::class, 'breaks'])->name('breaks');
        Route::get('/tickets', [DashboardController::class, 'tickets'])->name('tickets');
        Route::post('/tickets', [DashboardController::class, 'createTicket'])->name('tickets.store');
        Route::get('/ticket/{id}', [DashboardController::class, 'ticketDetail'])->name('ticket.detail');
        Route::get('/ticket/{id}/edit', [DashboardController::class, 'editTicket'])->name('ticket.edit');
        Route::put('/ticket/{id}', [DashboardController::class, 'updateTicket'])->name('ticket.update');
        Route::get('/projects', [DashboardController::class, 'projects'])->name('projects');
        Route::post('/projects/create', [DashboardController::class, 'createProject'])->name('projects.create');
        Route::get('/projects/{id}/edit', [DashboardController::class, 'editProject'])->name('projects.edit');
        Route::put('/projects/{id}', [DashboardController::class, 'updateProject'])->name('projects.update');
        Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');

        // Profile routes
        Route::get('/profile', [DashboardController::class, 'profile'])->name('profile');
        Route::put('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [DashboardController::class, 'changePassword'])->name('profile.password');
        Route::post('/profile/send-reset-token', [DashboardController::class, 'sendResetToken'])->name('profile.send-reset-token');

        // Analytics routes for web dashboard
        Route::get('/analytics/productivity-trends', [ReportController::class, 'productivityTrends'])->name('analytics.productivity-trends');
        Route::get('/analytics/user-utilization', [ReportController::class, 'userUtilizationAnalytics'])->name('analytics.user-utilization');
        Route::get('/analytics/ticket-completion', [ReportController::class, 'ticketCompletionAnalytics'])->name('analytics.ticket-completion');
        Route::get('/analytics/break-patterns', [ReportController::class, 'breakPatternAnalytics'])->name('analytics.break-patterns');
    });

