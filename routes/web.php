<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TranscriptionController;

/**
 * Dashboard (default landing)
 */
Route::get('/', [TranscriptionController::class, 'index'])->name('dashboard');


Route::prefix('transcriptions')->group(function () {
  Route::get('/', [TranscriptionController::class, 'index'])->name('transcriptions');
  Route::get('/data', [TranscriptionController::class, 'getData'])->name('transcriptions.data');
  Route::post('/upload', [TranscriptionController::class, 'upload'])->name('transcriptions.upload');
  Route::get('/preview/{id}', [TranscriptionController::class, 'preview'])->name('transcriptions');
  Route::get('/srt/{id}', [TranscriptionController::class, 'downloadSrt'])->name('transcriptions.srt');

  // Unified update: handles both inline updates and raw SRT updates
  Route::post('{id}/update-subtitles', [TranscriptionController::class, 'updateSubtitles'])
    ->name('updateSubtitles');

  // Download latest SRT
  // Route::get('{id}/download', [TranscriptionController::class, 'downloadSrt'])->name('download');

  Route::delete('/{id}/purge', [TranscriptionController::class, 'purge'])->name('transcriptions.purge');
  Route::get('/audio/{id}', [TranscriptionController::class, 'getAudio'])->name('transcriptions.audio');
});


/**
 * Admin & Settings
 */
Route::prefix('admin')->group(function () {
  Route::get('/', [AdminController::class, 'index'])->name('admin_panel');
});

Route::prefix('settings')->group(function () {
  Route::get('/', [SettingsController::class, 'index'])->name('settings');
});
