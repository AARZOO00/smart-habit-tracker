<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Habit extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'description',
        'frequency',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─────────────────────────────────────────────
    // RELATIONSHIPS
    // ─────────────────────────────────────────────

    /**
     * A habit has many logs (one per day).
     */
    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    /**
     * Only completed logs.
     */
    public function completedLogs(): HasMany
    {
        return $this->hasMany(HabitLog::class)->where('status', 'completed');
    }

    // ─────────────────────────────────────────────
    // STREAK CALCULATION
    // ─────────────────────────────────────────────

    /**
     * Calculate the current consecutive streak of completed days.
     *
     * Logic:
     *  1. Fetch all completed log dates, sorted descending (newest first).
     *  2. Start from today (or yesterday if today has no log yet).
     *  3. Walk backwards day by day — increment streak while dates are consecutive.
     *  4. Stop as soon as a day is missing from the logs.
     *
     * @return int  Number of consecutive days completed
     */
    public function getCurrentStreak(): int
    {
        // Get all completed dates as Carbon instances, newest first
        $completedDates = $this->completedLogs()
            ->orderBy('logged_date', 'desc')
            ->pluck('logged_date')
            ->map(fn($date) => Carbon::parse($date)->startOfDay())
            ->toArray();

        if (empty($completedDates)) {
            return 0;
        }

        $streak    = 0;
        $today     = Carbon::today();
        $checkDate = $today;

        // If today isn't logged yet, also allow streak from yesterday
        if (!in_array($today->toDateString(), array_map(fn($d) => $d->toDateString(), $completedDates))) {
            $checkDate = $today->copy()->subDay();
        }

        foreach ($completedDates as $date) {
            if ($date->toDateString() === $checkDate->toDateString()) {
                $streak++;
                $checkDate = $checkDate->subDay(); // Move one day back
            } else {
                break; // Gap found — streak ends
            }
        }

        return $streak;
    }

    /**
     * Calculate the longest streak ever recorded for this habit.
     *
     * @return int
     */
    public function getLongestStreak(): int
    {
        $completedDates = $this->completedLogs()
            ->orderBy('logged_date', 'asc')
            ->pluck('logged_date')
            ->map(fn($date) => Carbon::parse($date)->startOfDay())
            ->toArray();

        if (empty($completedDates)) {
            return 0;
        }

        $longestStreak = 1;
        $currentStreak = 1;

        for ($i = 1; $i < count($completedDates); $i++) {
            $diff = $completedDates[$i - 1]->diffInDays($completedDates[$i]);

            if ($diff === 1) {
                $currentStreak++;
                $longestStreak = max($longestStreak, $currentStreak);
            } else {
                $currentStreak = 1; // Reset on gap
            }
        }

        return $longestStreak;
    }

    /**
     * Get a summary of this habit including streaks and total completions.
     *
     * @return array
     */
    public function getSummary(): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'description'     => $this->description,
            'frequency'       => $this->frequency,
            'is_active'       => $this->is_active,
            'current_streak'  => $this->getCurrentStreak(),
            'longest_streak'  => $this->getLongestStreak(),
            'total_completed' => $this->completedLogs()->count(),
            'total_logged'    => $this->logs()->count(),
            'created_at'      => $this->created_at,
        ];
    }
}
