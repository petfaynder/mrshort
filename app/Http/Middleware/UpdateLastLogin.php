<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\DailyActivityService;
use App\Services\GamificationService;
use App\Services\StreakService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class UpdateLastLogin
{
    /**
     * Handle an incoming request.
     * Updates the user's last_login_at timestamp, daily login activity, and streak.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip completely when an admin is impersonating a user
        if (
            ($request->hasSession() && $request->session()->has('impersonating_from_admin_id'))
            || session()->has('impersonating_from_admin_id')
        ) {
            return $next($request);
        }

        if ($request->user()) {
            $user = $request->user();
            $lastLogin = $user->last_login_at ? Carbon::parse($user->last_login_at) : null;

            if ($lastLogin === null || !$lastLogin->isSameDay(now()) || $lastLogin->diffInHours(now()) >= 1) {
                $user->last_login_at = now();
                $user->save();

                try {
                    $dailyKey = 'daily_login_recorded_' . $user->id . '_' . now()->toDateString();

                    if (Cache::add($dailyKey, true, now()->endOfDay())) {
                        $activityService = new DailyActivityService();
                        $result = $activityService->recordActivity($user, 'daily_login', 1);

                        $gamificationService = new GamificationService();
                        $gamificationService->updateGoalProgress($user, 'daily_login', 1);
                    } else {
                        $streakService = new StreakService();
                        $result = $streakService->updateStreak($user);
                    }

                    if (!empty($result['milestones'])) {
                        session()->put('claimed_milestones', $result['milestones']);
                    }
                } catch (\Exception $e) {
                    Log::error('Daily login / streak update failed: ' . $e->getMessage());
                }
            }
        }

        return $next($request);
    }
}

