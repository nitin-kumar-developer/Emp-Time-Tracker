<?php

namespace App\Http\Controllers;

use App\Models\BreakLog;
use App\Models\TimeSession;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function productivity(Request $request)
    {
        $user = $request->user();

        // Only admin/manager
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $startDate = $request->query('start_date', now()->startOfMonth());
        $endDate = $request->query('end_date', now()->endOfMonth());
        $userId = $request->query('user_id');
        $projectId = $request->query('project_id');

        $query = TimeSession::with(['user', 'breakLogs', 'ticketLogs.ticket'])
            ->whereBetween('start_time', [$startDate, $endDate]);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $sessions = $query->get();

        $report = $sessions->groupBy('user_id')->map(function ($userSessions) {
            $user = $userSessions->first()->user;
            $totalActive = $userSessions->sum('total_active_minutes');
            $totalBreak = $userSessions->sum('break_minutes');
            $totalLunch = $userSessions->sum('lunch_minutes');
            $totalSessionTime = $totalActive + $totalBreak + $totalLunch;

            $ticketLogs = $userSessions->pluck('ticketLogs')->flatten();
            $ticketsWorked = $ticketLogs->pluck('ticket')->unique('id');

            return [
                'user' => $user->name,
                'total_active_minutes' => $totalActive,
                'total_break_minutes' => $totalBreak,
                'total_lunch_minutes' => $totalLunch,
                'total_session_minutes' => $totalSessionTime,
                'utilization_percentage' => $totalSessionTime > 0 ? round(($totalActive / $totalSessionTime) * 100, 2) : 0,
                'tickets_worked' => $ticketsWorked->count(),
                'average_time_per_ticket' => $ticketsWorked->count() > 0 ? round($totalActive / $ticketsWorked->count(), 2) : 0,
            ];
        })->values();

        return response()->json($report);
    }

    public function exportProductivityCsv(Request $request)
    {
        $user = $request->user();

        // Only admin/manager
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $startDate = $request->query('start_date', now()->startOfMonth());
        $endDate = $request->query('end_date', now()->endOfMonth());
        $userId = $request->query('user_id');

        $query = TimeSession::with(['user', 'breakLogs', 'ticketLogs.ticket'])
            ->whereBetween('start_time', [$startDate, $endDate]);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $sessions = $query->get();

        $report = $sessions->groupBy('user_id')->map(function ($userSessions) use ($startDate, $endDate) {
            $user = $userSessions->first()->user;
            $totalActive = $userSessions->sum('total_active_minutes');
            $totalBreak = $userSessions->sum('break_minutes');
            $totalLunch = $userSessions->sum('lunch_minutes');
            $totalSessionTime = $totalActive + $totalBreak + $totalLunch;

            $ticketLogs = $userSessions->pluck('ticketLogs')->flatten();
            $ticketsWorked = $ticketLogs->pluck('ticket')->unique('id');

            return [
                'User Name' => $user->name,
                'Email' => $user->email,
                'Total Active Minutes' => $totalActive,
                'Total Break Minutes' => $totalBreak,
                'Total Lunch Minutes' => $totalLunch,
                'Total Session Minutes' => $totalSessionTime,
                'Utilization %' => $totalSessionTime > 0 ? round(($totalActive / $totalSessionTime) * 100, 2) : 0,
                'Tickets Worked' => $ticketsWorked->count(),
                'Avg Time Per Ticket (min)' => $ticketsWorked->count() > 0 ? round($totalActive / $ticketsWorked->count(), 2) : 0,
                'Period Start' => $startDate->format('Y-m-d'),
                'Period End' => $endDate->format('Y-m-d'),
            ];
        })->values();

        return $this->exportToCsv($report, 'productivity_report_' . now()->format('Y-m-d') . '.csv');
    }

    public function exportTicketTimeCsv(Request $request)
    {
        $user = $request->user();

        // Only admin/manager
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $startDate = $request->query('start_date', now()->startOfMonth());
        $endDate = $request->query('end_date', now()->endOfMonth());
        $userId = $request->query('user_id');
        $projectId = $request->query('project_id');

        $query = TicketLog::with(['user', 'ticket.project', 'timeSession'])
            ->whereHas('timeSession', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_time', [$startDate, $endDate]);
            });

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($projectId) {
            $query->whereHas('ticket', function ($q) use ($projectId) {
                $q->where('project_id', $projectId);
            });
        }

        $ticketLogs = $query->get();

        $data = $ticketLogs->map(function ($log) {
            return [
                'Date' => $log->start_time->format('Y-m-d'),
                'User Name' => $log->user->name,
                'User Email' => $log->user->email,
                'Project Name' => $log->ticket->project->name ?? 'N/A',
                'Ticket ID' => $log->ticket->id,
                'Ticket Title' => $log->ticket->title,
                'Ticket Status' => $log->ticket->status,
                'Time Spent (minutes)' => $log->duration_minutes,
                'Time Spent (hours)' => round($log->duration_minutes / 60, 2),
                'Notes' => $log->notes ?? '',
                'Session Start' => $log->start_time->format('H:i'),
                'Session End' => $log->end_time->format('H:i'),
            ];
        });

        return $this->exportToCsv($data, 'ticket_time_report_' . now()->format('Y-m-d') . '.csv');
    }

    public function productivityTrends(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $period = $request->query('period', 'daily'); // daily, weekly, monthly
        $startDate = $request->query('start_date', now()->subDays(30));
        $endDate = $request->query('end_date', now());
        $userId = $request->query('user_id');

        $query = TimeSession::with(['user'])
            ->whereBetween('start_time', [$startDate, $endDate]);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $sessions = $query->get();

        $trends = [];
        if ($period === 'daily') {
            $trends = $sessions->groupBy(function ($session) {
                return $session->start_time->format('Y-m-d');
            })->map(function ($daySessions, $date) {
                return [
                    'date' => $date,
                    'total_active_minutes' => $daySessions->sum('total_active_minutes'),
                    'total_break_minutes' => $daySessions->sum('break_minutes'),
                    'total_lunch_minutes' => $daySessions->sum('lunch_minutes'),
                    'total_sessions' => $daySessions->count(),
                    'avg_utilization' => $this->calculateAverageUtilization($daySessions),
                ];
            })->values();
        } elseif ($period === 'weekly') {
            $trends = $sessions->groupBy(function ($session) {
                return $session->start_time->format('Y-W'); // Year-Week format
            })->map(function ($weekSessions, $week) {
                return [
                    'week' => $week,
                    'total_active_minutes' => $weekSessions->sum('total_active_minutes'),
                    'total_break_minutes' => $weekSessions->sum('break_minutes'),
                    'total_lunch_minutes' => $weekSessions->sum('lunch_minutes'),
                    'total_sessions' => $weekSessions->count(),
                    'avg_utilization' => $this->calculateAverageUtilization($weekSessions),
                ];
            })->values();
        } elseif ($period === 'monthly') {
            $trends = $sessions->groupBy(function ($session) {
                return $session->start_time->format('Y-m');
            })->map(function ($monthSessions, $month) {
                return [
                    'month' => $month,
                    'total_active_minutes' => $monthSessions->sum('total_active_minutes'),
                    'total_break_minutes' => $monthSessions->sum('break_minutes'),
                    'total_lunch_minutes' => $monthSessions->sum('lunch_minutes'),
                    'total_sessions' => $monthSessions->count(),
                    'avg_utilization' => $this->calculateAverageUtilization($monthSessions),
                ];
            })->values();
        }

        return response()->json($trends);
    }

    public function userUtilizationAnalytics(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $startDate = $request->query('start_date', now()->subDays(30));
        $endDate = $request->query('end_date', now());

        $users = User::where('role', '!=', 'admin')->get();

        $analytics = $users->map(function ($user) use ($startDate, $endDate) {
            $sessions = TimeSession::where('user_id', $user->id)
                ->whereBetween('start_time', [$startDate, $endDate])
                ->get();

            $totalActive = $sessions->sum('total_active_minutes');
            $totalBreak = $sessions->sum('break_minutes');
            $totalLunch = $sessions->sum('lunch_minutes');
            $totalSessionTime = $totalActive + $totalBreak + $totalLunch;

            $ticketLogs = TicketLog::where('user_id', $user->id)
                ->whereHas('timeSession', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('start_time', [$startDate, $endDate]);
                })
                ->get();

            return [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'total_active_minutes' => $totalActive,
                'total_break_minutes' => $totalBreak,
                'total_lunch_minutes' => $totalLunch,
                'total_session_minutes' => $totalSessionTime,
                'utilization_percentage' => $totalSessionTime > 0 ? round(($totalActive / $totalSessionTime) * 100, 2) : 0,
                'total_sessions' => $sessions->count(),
                'total_tickets_worked' => $ticketLogs->pluck('ticket_id')->unique()->count(),
                'avg_session_duration' => $sessions->count() > 0 ? round($totalSessionTime / $sessions->count(), 2) : 0,
                'most_productive_day' => $this->getMostProductiveDay($sessions),
            ];
        });

        return response()->json($analytics);
    }

    public function ticketCompletionAnalytics(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $startDate = $request->query('start_date', now()->subDays(30));
        $endDate = $request->query('end_date', now());
        $projectId = $request->query('project_id');

        $query = Ticket::with(['ticketLogs', 'project']);

        if ($projectId) {
            $query->where('project_id', $projectId);
        }

        $tickets = $query->get();

        $analytics = $tickets->map(function ($ticket) use ($startDate, $endDate) {
            $logs = $ticket->ticketLogs()->whereBetween('start_time', [$startDate, $endDate])->get();

            $totalTime = $logs->sum('duration_minutes');
            $uniqueUsers = $logs->pluck('user_id')->unique()->count();

            return [
                'ticket_id' => $ticket->id,
                'ticket_title' => $ticket->title,
                'project_name' => $ticket->project->name ?? 'N/A',
                'status' => $ticket->status,
                'priority' => $ticket->priority,
                'total_time_spent' => $totalTime,
                'total_time_hours' => round($totalTime / 60, 2),
                'unique_contributors' => $uniqueUsers,
                'avg_time_per_user' => $uniqueUsers > 0 ? round($totalTime / $uniqueUsers, 2) : 0,
                'completion_percentage' => $ticket->status === 'done' ? 100 : ($totalTime > 0 ? min(95, round(($totalTime / 480) * 100, 2)) : 0), // Assuming 8 hours = 100%
                'created_at' => $ticket->created_at->format('Y-m-d'),
                'due_date' => $ticket->due_date?->format('Y-m-d'),
                'days_overdue' => $ticket->due_date && $ticket->due_date->isPast() && $ticket->status !== 'done' ?
                    now()->diffInDays($ticket->due_date) : 0,
            ];
        });

        return response()->json($analytics);
    }

    public function breakPatternAnalytics(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $startDate = $request->query('start_date', now()->subDays(30));
        $endDate = $request->query('end_date', now());
        $userId = $request->query('user_id');

        $query = BreakLog::with(['timeSession.user'])
            ->whereHas('timeSession', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_time', [$startDate, $endDate]);
            });

        if ($userId) {
            $query->whereHas('timeSession', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            });
        }

        $breaks = $query->get();

        $breakPatterns = $breaks->groupBy('type')->map(function ($typeBreaks, $type) {
            $totalDuration = $typeBreaks->sum('duration_minutes');
            $avgDuration = $typeBreaks->avg('duration_minutes');
            $count = $typeBreaks->count();

            // Group by hour of day
            $hourlyDistribution = $typeBreaks->groupBy(function ($break) {
                return $break->start_time->format('H');
            })->map(function ($hourBreaks) {
                return [
                    'hour' => $hourBreaks->first()->start_time->format('H'),
                    'count' => $hourBreaks->count(),
                    'avg_duration' => round($hourBreaks->avg('duration_minutes'), 2),
                ];
            })->values();

            return [
                'break_type' => $type,
                'total_count' => $count,
                'total_duration_minutes' => $totalDuration,
                'avg_duration_minutes' => round($avgDuration, 2),
                'hourly_distribution' => $hourlyDistribution,
            ];
        });

        return response()->json($breakPatterns);
    }

    private function calculateAverageUtilization($sessions)
    {
        if ($sessions->isEmpty()) return 0;

        $totalUtilization = $sessions->sum(function ($session) {
            $totalTime = $session->total_active_minutes + $session->break_minutes + $session->lunch_minutes;
            return $totalTime > 0 ? ($session->total_active_minutes / $totalTime) * 100 : 0;
        });

        return round($totalUtilization / $sessions->count(), 2);
    }

    private function getMostProductiveDay($sessions)
    {
        if ($sessions->isEmpty()) return null;

        return $sessions->groupBy(function ($session) {
            return $session->start_time->format('l'); // Day name
        })->map(function ($daySessions) {
            return $daySessions->sum('total_active_minutes');
        })->sortDesc()->keys()->first();
    }

    private function exportToCsv($data, $filename)
    {
        if ($data->isEmpty()) {
            $data = collect([['No data available for the selected period']]);
        }

        $headers = array_keys($data->first());

        return new StreamedResponse(function () use ($data, $headers) {
            $handle = fopen('php://output', 'w');

            // Write CSV headers
            fputcsv($handle, $headers);

            // Write data rows
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
