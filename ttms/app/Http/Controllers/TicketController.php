<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\TimeSession;
use App\Models\User;
use App\Notifications\TicketAssigned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Carbon\Carbon;

class TicketController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'project_id' => 'nullable|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:bug,enhancement,develop',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
        ]);

        $user = $request->user();

        // Only admin/manager can create
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $ticket = Ticket::create([
            'project_id' => $request->project_id,
            'title' => $request->title,
            'description' => $request->description,
            'type' => $request->type,
            'assigned_to' => $request->assigned_to,
            'priority' => $request->priority,
            'created_by' => $user->id,
            'due_date' => $request->due_date,
        ]);

        // Send notification to assigned user
        if ($ticket->assigned_to) {
            $assignedUser = User::find($ticket->assigned_to);
            if ($assignedUser) {
                $assignedUser->notify(new TicketAssigned($ticket));
            }
        }

        return response()->json($ticket, 201);
    }

    public function assign(Request $request)
    {
        $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
            'assigned_to' => 'required|exists:users,id',
        ]);

        $user = $request->user();

        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $ticket = Ticket::find($request->ticket_id);
        $ticket->update(['assigned_to' => $request->assigned_to]);

        return response()->json($ticket);
    }

    public function index(Request $request)
    {
        $query = Ticket::with(['project', 'assignedUser', 'creator']);

        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $tickets = $query->get();

        return response()->json($tickets);
    }

    public function start(Request $request)
    {
        $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
        ]);

        $user = $request->user();

        // Find active session
        $activeSession = TimeSession::where('user_id', $user->id)
            ->whereNull('end_time')
            ->first();

        if (!$activeSession) {
            return response()->json(['error' => 'No active time session'], 400);
        }

        // Check if already working on a ticket
        $ongoingLog = TicketLog::where('time_session_id', $activeSession->id)
            ->whereNull('end_time')
            ->first();

        if ($ongoingLog) {
            return response()->json(['error' => 'Already working on a ticket'], 400);
        }

        $log = TicketLog::create([
            'ticket_id' => $request->ticket_id,
            'user_id' => $user->id,
            'time_session_id' => $activeSession->id,
            'start_time' => Carbon::now(),
        ]);

        return response()->json($log, 201);
    }

    public function stop(Request $request)
    {
        $request->validate([
            'ticket_id' => 'required|exists:tickets,id',
            'notes' => 'nullable|string',
        ]);

        $user = $request->user();

        // Find active session
        $activeSession = TimeSession::where('user_id', $user->id)
            ->whereNull('end_time')
            ->first();

        if (!$activeSession) {
            return response()->json(['error' => 'No active time session'], 400);
        }

        $log = TicketLog::where('ticket_id', $request->ticket_id)
            ->where('time_session_id', $activeSession->id)
            ->whereNull('end_time')
            ->first();

        if (!$log) {
            return response()->json(['error' => 'No active work on this ticket'], 400);
        }

        $endTime = Carbon::now();
        $duration = $endTime->diffInMinutes($log->start_time);

        $log->update([
            'end_time' => $endTime,
            'duration_minutes' => $duration,
            'notes' => $request->notes,
        ]);

        // Update session active minutes
        $activeSession->increment('total_active_minutes', $duration);

        return response()->json($log);
    }

    public function logs(Request $request, $ticketId)
    {
        $user = $request->user();

        // Check if user can view (assigned, creator, or admin/manager)
        $ticket = Ticket::find($ticketId);
        if (!$ticket) {
            return response()->json(['error' => 'Ticket not found'], 404);
        }

        if ($ticket->assigned_to != $user->id && $ticket->created_by != $user->id && !in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $logs = TicketLog::where('ticket_id', $ticketId)->with(['user', 'timeSession'])->get();

        return response()->json($logs);
    }
}
