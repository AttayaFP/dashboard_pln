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
Route::get('/data/kpi', [DashboardController::class, 'kpi'])->name('data.kpi');
Route::get('/data/chart-data', [DashboardController::class, 'chartData'])->name('data.chart');
Route::get('/data/records', [DashboardController::class, 'records'])->name('data.records');
Route::get('/data/records/{no}', [DashboardController::class, 'detail'])->name('data.detail')->whereNumber('no');
Route::get('/export/csv', [DashboardController::class, 'exportCsv'])->name('export.csv');
Route::get('/data/export-chunk', [DashboardController::class, 'exportChunk'])->name('data.export_chunk');
Route::get('/api/export-chunk', [DashboardController::class, 'exportChunk'])->name('api.export_chunk');
