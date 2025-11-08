<?php

namespace App\Http\Controllers;

use App\Models\TimeSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TimeSessionController extends Controller
{
    public function start(Request $request)
    {
        // Check if user already has an active session
        $activeSession = TimeSession::where('user_id', Auth::id())
            ->whereNull('end_time')
            ->first();

        if ($activeSession) {
            return response()->json(['message' => 'You already have an active session'], 400);
        }

        $session = TimeSession::create([
            'user_id' => Auth::id(),
            'start_time' => now(),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        return response()->json([
            'session' => $session,
            'message' => 'Session started successfully'
        ], 201);
    }

    public function end(Request $request)
    {
        $session = TimeSession::where('user_id', Auth::id())
            ->whereNull('end_time')
            ->first();

        if (!$session) {
            return response()->json(['message' => 'No active session found'], 404);
        }

        // Check if lunch was logged during this session
        $lunchLogged = $session->lunch_minutes > 0;

        // Calculate session duration
        $sessionDuration = abs(now()->diffInMinutes($session->start_time));

        // If no lunch was logged and session is longer than 4 hours, auto-deduct 60 minutes for lunch
        $defaultLunchMinutes = 0;
        if (!$lunchLogged && $sessionDuration > 240) { // 4 hours = 240 minutes
            $defaultLunchMinutes = 60; // 1 hour default lunch
        }



        // Calculate total active minutes (session duration minus breaks and lunch)
        $totalActiveMinutes = $sessionDuration - $session->break_minutes - ($session->lunch_minutes + $defaultLunchMinutes);

        $session->update([
            'end_time' => now(),
            'total_active_minutes' => $totalActiveMinutes,
            'lunch_minutes' => $session->lunch_minutes + $defaultLunchMinutes, // Update lunch minutes
        ]);

        $message = 'Session ended successfully';
        if ($defaultLunchMinutes > 0) {
            $message .= ". Auto-deducted {$defaultLunchMinutes} minutes for lunch.";
        }

        return response()->json([
            'session' => $session,
            'message' => $message,
            'auto_lunch_deducted' => $defaultLunchMinutes > 0
        ]);
    }
}