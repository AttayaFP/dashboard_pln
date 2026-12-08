<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/gangguan/upload', [DashboardController::class, 'uploadForm'])->name('gangguan.upload');
Route::post('/gangguan/upload', [DashboardController::class, 'uploadStore'])->name('gangguan.upload.store');
Route::get('/api/kpi', [DashboardController::class, 'kpi'])->name('api.kpi');
Route::get('/api/chart-data', [DashboardController::class, 'chartData'])->name('chart.data');
Route::get('/api/records', [DashboardController::class, 'records'])->name('api.records');
Route::get('/api/records/{no}', [DashboardController::class, 'detail'])->name('api.detail')->whereNumber('no');
Route::get('/export/csv', [DashboardController::class, 'exportCsv'])->name('export.csv');
