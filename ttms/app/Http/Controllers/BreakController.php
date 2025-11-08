<?php

namespace App\Http\Controllers;

use App\Models\BreakLog;
use App\Models\TimeSession;
use Illuminate\Http\Request;
use Carbon\Carbon;

class BreakController extends Controller
{
    public function start(Request $request)
    {
        $request->validate([
            'type' => 'required|in:break,lunch',
        ]);

        $user = $request->user();

        // Find active session (no end_time)
        $activeSession = TimeSession::where('user_id', $user->id)
            ->whereNull('end_time')
            ->first();

        if (!$activeSession) {
            return response()->json(['error' => 'No active time session'], 400);
        }

        // Check if there's an ongoing break
        $ongoingBreak = BreakLog::where('time_session_id', $activeSession->id)
            ->whereNull('end_time')
            ->first();

        if ($ongoingBreak) {
            return response()->json(['error' => 'There is already an ongoing break'], 400);
        }

        $break = BreakLog::create([
            'time_session_id' => $activeSession->id,
            'type' => $request->type,
            'start_time' => Carbon::now(),
        ]);

        return response()->json($break, 201);
    }

    public function end(Request $request)
    {
        $request->validate([
            'break_id' => 'required|integer',
        ]);

        $user = $request->user();

        $break = BreakLog::where('id', $request->break_id)
            ->whereHas('timeSession', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->first();

        if (!$break) {
            return response()->json(['error' => 'Break not found'], 404);
        }

        if ($break->end_time) {
            return response()->json(['error' => 'Break already ended'], 400);
        }

        $endTime = Carbon::now();
        $duration = $endTime->diffInMinutes($break->start_time);

        $break->update([
            'end_time' => $endTime,
            'duration_minutes' => $duration,
        ]);

        // Update session break/lunch minutes
        $session = $break->timeSession;
        if ($break->type === 'break') {
            $session->increment('break_minutes', $duration);
        } else {
            $session->increment('lunch_minutes', $duration);
        }

        return response()->json($break);
    }

    public function index(Request $request, $userId)
    {
        // Allow admin/manager to view others, employees only themselves
        $user = $request->user();
        if ($user->id != $userId && !in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $breaks = BreakLog::whereHas('timeSession', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->with('timeSession')->get();

        return response()->json($breaks);
    }
}
