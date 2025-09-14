<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DataCleanerController;

// Main UI
Route::get('/', [DataCleanerController::class, 'index'])->name('cleaner.index');

// Interactive mode
Route::get('/get-next-item', [DataCleanerController::class, 'getNextItem'])->name('cleaner.next');
Route::post('/process-item', [DataCleanerController::class, 'processItem'])->name('cleaner.process');
Route::post('/skip-item', [DataCleanerController::class, 'skipItem'])->name('cleaner.skip');

// Automatic batch processing
Route::post('/run-automatic', [DataCleanerController::class, 'runAutomatic'])->name('cleaner.automatic.run');

// Prompt management
Route::get('/get-prompts', [DataCleanerController::class, 'getPrompts'])->name('cleaner.prompts.get');
Route::post('/save-prompts', [DataCleanerController::class, 'savePrompts'])->name('cleaner.prompts.save');

// SQL-first hierarchy & brands
Route::get('/get-hierarchy', [DataCleanerController::class, 'getHierarchy'])->name('cleaner.hierarchy');
Route::get('/get-brands',    [DataCleanerController::class, 'getBrands'])->name('cleaner.brands');

// Training data review (optional)
Route::get('/training-data',         [DataCleanerController::class, 'getTrainingData'])->name('cleaner.training.get');
Route::post('/training-data/update', [DataCleanerController::class, 'updateTrainingData'])->name('cleaner.training.update');

// REAL-TIME APP LOG
Route::get('/logs',  [DataCleanerController::class, 'getLogs'])->name('cleaner.logs.get');
Route::post('/logs', [DataCleanerController::class, 'addLog'])->name('cleaner.logs.add');

// Health check
Route::get('/healthz', fn () => response()->json(['ok' => true, 'ts' => now()->toISOString()]));
// live log poll
Route::get('/app-log', [DataCleanerController::class,'appLog'])->name('cleaner.log');
Route::get('/prompt-versions', [DataCleanerController::class, 'listPrompts'])->name('cleaner.prompts.list');
Route::get('/prompt-versiongit', [DataCleanerController::class, 'listPrompts'])->name('cleaner.prompts.list');
//atif test route