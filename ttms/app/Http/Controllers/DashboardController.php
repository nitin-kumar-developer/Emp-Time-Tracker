<?php

namespace App\Http\Controllers;

use App\Models\BreakLog;
use App\Models\TimeSession;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use App\Models\Project;
use App\Notifications\TicketAssigned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Str;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Overview metrics
        $totalUsers = User::count();
        $activeSessions = TimeSession::whereNull('end_time')->count();
        $totalTickets = Ticket::count();
        $completedTickets = Ticket::where('status', 'done')->count();

        // Recent activity
        $recentSessions = TimeSession::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentTickets = Ticket::with('assignedUser', 'creator')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'totalUsers',
            'activeSessions',
            'totalTickets',
            'completedTickets',
            'recentSessions',
            'recentTickets'
        ));
    }

    public function breaks(Request $request)
    {
        $user = auth()->user();
        $query = BreakLog::with('timeSession.user');

        // Filter by user if not admin/manager
        if (!in_array($user->role, ['admin', 'manager'])) {
            $query->whereHas('timeSession', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        // Filters
        if ($request->user_id) {
            $query->whereHas('timeSession', function ($q) use ($request) {
                $q->where('user_id', $request->user_id);
            });
        }

        if ($request->date_from) {
            $query->where('start_time', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('start_time', '<=', $request->date_to . ' 23:59:59');
        }

        $breaks = $query->orderBy('start_time', 'desc')->paginate(20);

        $users = User::all(); // For filter dropdown

        return view('dashboard.breaks', compact('breaks', 'users'));
    }

    public function tickets(Request $request)
    {
        $user = auth()->user();
        $query = Ticket::with('assignedUser', 'creator', 'project');

        // Filter based on role
        if ($user->role === 'employee') {
            $query->where('assigned_to', $user->id);
        }

        // Filters
        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        if ($request->assigned_to) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        $tickets = $query->orderBy('created_at', 'desc')->paginate(20);

        $users = User::all();
        $projects = Project::all();

        return view('dashboard.tickets', compact('tickets', 'users', 'projects'));
    }

    public function projects()
    {
        $user = auth()->user();
        $query = Project::with('manager', 'tickets');

        // Filter projects based on role
        if ($user->role === 'manager') {
            $query->where('manager_id', $user->id);
        }
        // Admin sees all projects

        $projects = $query->get();
        $users = User::all();

        // Calculate project metrics
        foreach ($projects as $project) {
            $project->total_tickets = $project->tickets->count();
            $project->completed_tickets = $project->tickets->where('status', 'done')->count();
            $project->in_progress_tickets = $project->tickets->where('status', 'in_progress')->count();
            $project->overdue_tickets = $project->tickets->where('due_date', '<', now())->where('status', '!=', 'done')->count();

            // Calculate total logged time
            $totalMinutes = 0;
            foreach ($project->tickets as $ticket) {
                $totalMinutes += $ticket->ticketLogs->sum('duration_minutes');
            }
            $project->total_logged_hours = round($totalMinutes / 60, 2);
        }

        return view('dashboard.projects', compact('projects', 'users'));
    }

    public function reports(Request $request)
    {
        $user = auth()->user();

        // Date range
        $dateFrom = $request->date_from ? Carbon::parse($request->date_from) : now()->startOfMonth();
        $dateTo = $request->date_to ? Carbon::parse($request->date_to) : now()->endOfMonth();

        // Productivity metrics
        $sessions = TimeSession::whereBetween('start_time', [$dateFrom, $dateTo])
            ->with('user')
            ->get();

        $totalActiveMinutes = $sessions->sum('total_active_minutes');
        $totalBreakMinutes = $sessions->sum('break_minutes');
        $totalLunchMinutes = $sessions->sum('lunch_minutes');

        $utilizationRate = $totalActiveMinutes > 0 ?
            round(($totalActiveMinutes / ($totalActiveMinutes + $totalBreakMinutes + $totalLunchMinutes)) * 100, 2) : 0;

        // Tickets completed
        $ticketsCompleted = Ticket::where('status', 'done')
            ->whereBetween('updated_at', [$dateFrom, $dateTo])
            ->count();

        // Average time per ticket
        $completedTickets = Ticket::where('status', 'done')
            ->whereBetween('updated_at', [$dateFrom, $dateTo])
            ->with('ticketLogs')
            ->get();

        $totalTicketMinutes = 0;
        foreach ($completedTickets as $ticket) {
            $totalTicketMinutes += $ticket->ticketLogs->sum('duration_minutes');
        }

        $avgTimePerTicket = $completedTickets->count() > 0 ?
            round($totalTicketMinutes / $completedTickets->count() / 60, 2) : 0;

        // Overdue tickets
        $overdueTickets = Ticket::where('due_date', '<', now())
            ->where('status', '!=', 'done')
            ->with('assignedUser')
            ->get();

        // User productivity
        $userProductivity = [];
        $users = User::all();
        foreach ($users as $u) {
            $userSessions = $sessions->where('user_id', $u->id);
            $userActiveMinutes = $userSessions->sum('total_active_minutes');
            $userBreakMinutes = $userSessions->sum('break_minutes');
            $userLunchMinutes = $userSessions->sum('lunch_minutes');

            $userProductivity[] = [
                'user' => $u,
                'active_hours' => round($userActiveMinutes / 60, 2),
                'break_hours' => round(($userBreakMinutes + $userLunchMinutes) / 60, 2),
                'utilization' => $userActiveMinutes + $userBreakMinutes + $userLunchMinutes > 0 ?
                    round(($userActiveMinutes / ($userActiveMinutes + $userBreakMinutes + $userLunchMinutes)) * 100, 2) : 0,
                'tickets_completed' => Ticket::where('assigned_to', $u->id)
                    ->where('status', 'done')
                    ->whereBetween('updated_at', [$dateFrom, $dateTo])
                    ->count()
            ];
        }

        return view('dashboard.reports', compact(
            'dateFrom',
            'dateTo',
            'totalActiveMinutes',
            'totalBreakMinutes',
            'totalLunchMinutes',
            'utilizationRate',
            'ticketsCompleted',
            'avgTimePerTicket',
            'overdueTickets',
            'userProductivity'
        ));
    }

    public function createProject(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'manager_id' => 'required|exists:users,id',
        ]);

        $user = auth()->user();

        // Only admin can create projects
        if ($user->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        Project::create($request->all());

        return redirect()->route('projects')->with('success', 'Project created successfully!');
    }

    public function editProject($id)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $project = Project::findOrFail($id);
        $users = User::where('role', 'manager')->get(); // Only managers can be project managers

        return view('dashboard.project_edit', compact('project', 'users'));
    }

    public function updateProject(Request $request, $id)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'manager_id' => 'required|exists:users,id',
        ]);

        $project = Project::findOrFail($id);
        $project->update($request->all());

        return redirect()->route('projects')->with('success', 'Project updated successfully!');
    }

    public function createTicket(Request $request)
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

        $user = auth()->user();

        // Only admin/manager can create
        if (!in_array($user->role, ['admin', 'manager'])) {
            abort(403, 'Unauthorized');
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

        return redirect()->route('tickets')->with('success', 'Ticket created successfully!');
    }

    public function editTicket($id)
    {
        $ticket = Ticket::findOrFail($id);
        $user = auth()->user();

        // Only admin/manager or assigned user can edit
        if (!in_array($user->role, ['admin', 'manager']) && $ticket->assigned_to !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $users = User::all();
        $projects = Project::all();

        return view('dashboard.ticket_edit', compact('ticket', 'users', 'projects'));
    }

    public function updateTicket(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);
        $user = auth()->user();

        // Only admin/manager or assigned user can update
        if (!in_array($user->role, ['admin', 'manager']) && $ticket->assigned_to !== $user->id) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'project_id' => 'nullable|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:bug,enhancement,develop',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'required|in:low,medium,high',
            'status' => 'required|in:open,in_progress,done',
            'due_date' => 'nullable|date',
        ]);

        $ticket->update([
            'project_id' => $request->project_id,
            'title' => $request->title,
            'description' => $request->description,
            'type' => $request->type,
            'assigned_to' => $request->assigned_to,
            'priority' => $request->priority,
            'status' => $request->status,
            'due_date' => $request->due_date,
        ]);

        return redirect()->route('ticket.detail', $ticket->id)->with('success', 'Ticket updated successfully!');
    }

    public function profile()
    {
        $user = auth()->user();
        return view('dashboard.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return redirect()->route('profile')->with('success', 'Profile updated successfully!');
    }

    public function changePassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Check if current password is correct
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('profile')->with('success', 'Password changed successfully!');
    }

    public function sendResetToken(Request $request)
    {
        $request->validate([
            'email' => 'required|string|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        // Generate a reset token
        $token = Str::random(64);
        $user->update(['remember_token' => $token]);

        // Send email with reset token (simplified - in production use proper mail system)
        // For now, we'll just return the token in the response for testing
        // In production, you would send this via email

        return response()->json([
            'message' => 'Reset token sent to your email',
            'token' => $token, // Remove this in production
            'reset_url' => route('password.reset', ['token' => $token, 'email' => $user->email])
        ]);
    }

    public function ticketDetail($id)
    {
        $ticket = Ticket::with('assignedUser', 'creator', 'ticketLogs.user')->findOrFail($id);

        // Check permissions
        $user = auth()->user();
        if ($user->role === 'employee' && $ticket->assigned_to !== $user->id) {
            abort(403);
        }

        $totalLoggedMinutes = $ticket->ticketLogs->sum('duration_minutes');
        $totalLoggedHours = round($totalLoggedMinutes / 60, 2);

        return view('dashboard.ticket_detail', compact('ticket', 'totalLoggedHours'));
    }
}