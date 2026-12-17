<?php

use App\Http\Controllers\JorfLogReportController;
use Illuminate\Support\Facades\Route;

$app_name = $app_name ?? env('APP_NAME', 'app');

Route::prefix($app_name)

    ->group(function () {
    Route::get('/reports/jorf-logs', [JorfLogReportController::class, 'index'])
        ->name('reports.jorf-logs.page');

    Route::get('/api/reports/jorf-logs', [JorfLogReportController::class, 'data'])
        ->name('api.reports.jorf-logs');
    Route::get('/api/reports/jorf-logs/export', [JorfLogReportController::class, 'export'])
        ->name('api.reports.jorf-logs.export');
});
