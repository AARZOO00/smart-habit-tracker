<?php

use App\Http\Controllers\HabitController;
use App\Http\Controllers\HabitLogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Smart Habit Tracker — API Routes
|--------------------------------------------------------------------------
|
| All routes are prefixed with /api automatically by Laravel.
|
| Habits:
|   GET    /api/habits               → List all habits + streak info
|   POST   /api/habits               → Create a new habit
|   GET    /api/habits/{id}          → Show single habit with summary
|   PUT    /api/habits/{id}          → Update a habit
|   DELETE /api/habits/{id}          → Deactivate (or permanently delete)
|   GET    /api/habits/{id}/streak   → Detailed streak statistics
|
| Habit Logs:
|   GET    /api/habits/{id}/logs          → List logs (optional ?month=YYYY-MM)
|   POST   /api/habits/{id}/logs          → Log completed or missed
|   DELETE /api/habits/{id}/logs/{logId}  → Remove a log entry
|   GET    /api/habits/{id}/logs/today    → Check if logged today
|
*/

// ── Habit Routes ──────────────────────────────────────────────────────────────
Route::prefix('habits')->group(function () {

    Route::get('/',         [HabitController::class, 'index']);   // List all
    Route::post('/',        [HabitController::class, 'store']);   // Create
    Route::get('/{habit}',  [HabitController::class, 'show']);    // Show one
    Route::put('/{habit}',  [HabitController::class, 'update']);  // Update
    Route::delete('/{habit}', [HabitController::class, 'destroy']); // Delete/deactivate
    Route::get('/{habit}/streak', [HabitController::class, 'streak']); // Streak stats

    // ── Habit Log Routes (nested under habits) ────────────────────────────────
    Route::prefix('/{habit}/logs')->group(function () {

        Route::get('/',              [HabitLogController::class, 'index']);   // List logs
        Route::post('/',             [HabitLogController::class, 'store']);   // Add log
        Route::get('/today',         [HabitLogController::class, 'today']);   // Check today
        Route::delete('/{log}',      [HabitLogController::class, 'destroy']); // Remove log

    });
});
