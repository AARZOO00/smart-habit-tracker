<?php

namespace App\Http\Controllers;

use App\Models\Habit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HabitController extends Controller
{
    // ─────────────────────────────────────────────
    // GET /api/habits
    // ─────────────────────────────────────────────

    /**
     * Return all habits with their current streak info.
     */
    public function index(): JsonResponse
    {
        $habits = Habit::where('is_active', true)
            ->latest()
            ->get()
            ->map(fn($habit) => $habit->getSummary());

        return response()->json([
            'success' => true,
            'data'    => $habits,
            'count'   => $habits->count(),
        ]);
    }

    // ─────────────────────────────────────────────
    // POST /api/habits
    // ─────────────────────────────────────────────

    /**
     * Create a new habit.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'frequency'   => ['required', Rule::in(['daily', 'weekly'])],
        ]);

        $habit = Habit::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Habit created successfully.',
            'data'    => $habit->getSummary(),
        ], 201);
    }

    // ─────────────────────────────────────────────
    // GET /api/habits/{id}
    // ─────────────────────────────────────────────

    /**
     * Return a single habit with full summary.
     */
    public function show(Habit $habit): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $habit->getSummary(),
        ]);
    }

    // ─────────────────────────────────────────────
    // PUT /api/habits/{id}
    // ─────────────────────────────────────────────

    /**
     * Update an existing habit.
     */
    public function update(Request $request, Habit $habit): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
            'frequency'   => ['sometimes', Rule::in(['daily', 'weekly'])],
            'is_active'   => 'sometimes|boolean',
        ]);

        $habit->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Habit updated successfully.',
            'data'    => $habit->fresh()->getSummary(),
        ]);
    }

    // ─────────────────────────────────────────────
    // DELETE /api/habits/{id}
    // ─────────────────────────────────────────────

    /**
     * Soft-delete a habit by marking it inactive (preserves log history).
     * Use ?permanent=true to hard-delete.
     */
    public function destroy(Request $request, Habit $habit): JsonResponse
    {
        if ($request->boolean('permanent')) {
            $habit->delete(); // Hard delete — removes all logs too (cascade)
            return response()->json([
                'success' => true,
                'message' => 'Habit permanently deleted.',
            ]);
        }

        // Soft delete: just deactivate
        $habit->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Habit deactivated. Pass ?permanent=true to delete permanently.',
        ]);
    }

    // ─────────────────────────────────────────────
    // GET /api/habits/{id}/streak
    // ─────────────────────────────────────────────

    /**
     * Return detailed streak stats for a habit.
     */
    public function streak(Habit $habit): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'habit_id'        => $habit->id,
                'habit_name'      => $habit->name,
                'current_streak'  => $habit->getCurrentStreak(),
                'longest_streak'  => $habit->getLongestStreak(),
                'total_completed' => $habit->completedLogs()->count(),
                'total_logged'    => $habit->logs()->count(),
            ],
        ]);
    }
}
