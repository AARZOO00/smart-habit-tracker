<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use App\Models\HabitLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class HabitLogController extends Controller
{
    // ─────────────────────────────────────────────
    // GET /api/habits/{habit}/logs
    // ─────────────────────────────────────────────

    /**
     * List all logs for a specific habit.
     * Supports optional ?month=2024-06 filter.
     */
    public function index(Request $request, Habit $habit): JsonResponse
    {
        $query = $habit->logs()->orderBy('logged_date', 'desc');

        // Optional: filter by month (e.g. ?month=2024-06)
        if ($request->has('month')) {
            $month = Carbon::parse($request->input('month'));
            $query->whereYear('logged_date', $month->year)
                  ->whereMonth('logged_date', $month->month);
        }

        $logs = $query->get();

        return response()->json([
            'success' => true,
            'habit'   => [
                'id'   => $habit->id,
                'name' => $habit->name,
            ],
            'data'    => $logs,
            'count'   => $logs->count(),
        ]);
    }

    // ─────────────────────────────────────────────
    // POST /api/habits/{habit}/logs
    // ─────────────────────────────────────────────

    /**
     * Log a completion or missed entry for a habit.
     *
     * If a log already exists for the given date, it updates it (upsert behavior).
     * Defaults logged_date to today if not provided.
     */
    public function store(Request $request, Habit $habit): JsonResponse
    {
        $validated = $request->validate([
            'logged_date' => 'nullable|date|before_or_equal:today',
            'status'      => ['required', Rule::in(['completed', 'missed'])],
            'notes'       => 'nullable|string|max:500',
        ]);

        // Default to today if no date provided
        $loggedDate = isset($validated['logged_date'])
            ? Carbon::parse($validated['logged_date'])->toDateString()
            : Carbon::today()->toDateString();

        // updateOrCreate prevents duplicate logs on the same day
        $log = HabitLog::updateOrCreate(
            [
                'habit_id'    => $habit->id,
                'logged_date' => $loggedDate,
            ],
            [
                'status' => $validated['status'],
                'notes'  => $validated['notes'] ?? null,
            ]
        );

        $wasRecentlyCreated = $log->wasRecentlyCreated;

        return response()->json([
            'success'         => true,
            'message'         => $wasRecentlyCreated
                ? 'Log created successfully.'
                : 'Existing log updated.',
            'data'            => $log,
            'current_streak'  => $habit->getCurrentStreak(),
        ], $wasRecentlyCreated ? 201 : 200);
    }

    // ─────────────────────────────────────────────
    // DELETE /api/habits/{habit}/logs/{log}
    // ─────────────────────────────────────────────

    /**
     * Remove a specific log entry (e.g., incorrect submission).
     * Ensures the log belongs to the given habit.
     */
    public function destroy(Habit $habit, HabitLog $log): JsonResponse
    {
        // Safety check: ensure this log belongs to the specified habit
        if ($log->habit_id !== $habit->id) {
            return response()->json([
                'success' => false,
                'message' => 'Log does not belong to this habit.',
            ], 403);
        }

        $log->delete();

        return response()->json([
            'success' => true,
            'message' => 'Log entry removed.',
        ]);
    }

    // ─────────────────────────────────────────────
    // GET /api/habits/{habit}/logs/today
    // ─────────────────────────────────────────────

    /**
     * Check whether a habit has been logged today.
     */
    public function today(Habit $habit): JsonResponse
    {
        $log = $habit->logs()
            ->where('logged_date', Carbon::today()->toDateString())
            ->first();

        return response()->json([
            'success'      => true,
            'logged_today' => (bool) $log,
            'data'         => $log,
        ]);
    }
}
