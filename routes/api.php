<?php

use App\Http\Controllers\Api\TranscriptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider
|
*/

Route::post('/upload-audio', [TranscriptionController::class, 'upload']);
Route::get('/get-transcription', [TranscriptionController::class, 'getTranscription']);
//Default route
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
  return $request->user();
});
