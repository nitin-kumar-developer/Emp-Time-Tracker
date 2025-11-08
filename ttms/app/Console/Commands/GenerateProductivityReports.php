<?php

namespace App\Console\Commands;

use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GenerateProductivityReports extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:generate-productivity
                            {--period=weekly : Report period (weekly, monthly)}
                            {--email : Send reports via email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate automated productivity reports';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $period = $this->option('period');
        $sendEmail = $this->option('email');

        $this->info("Generating {$period} productivity reports...");

        // Determine date range based on period
        $endDate = now();
        if ($period === 'weekly') {
            $startDate = now()->startOfWeek();
        } elseif ($period === 'monthly') {
            $startDate = now()->startOfMonth();
        } else {
            $this->error('Invalid period. Use "weekly" or "monthly".');
            return 1;
        }

        // Generate productivity data
        $reportData = $this->generateProductivityData($startDate, $endDate);

        // Generate CSV report
        $csvContent = $this->generateCsvReport($reportData, $period, $startDate, $endDate);

        // Save report to storage
        $filename = "productivity_report_{$period}_" . now()->format('Y-m-d_H-i-s') . '.csv';
        Storage::put("reports/{$filename}", $csvContent);

        $this->info("Report saved: storage/app/reports/{$filename}");

        // Generate summary
        $summary = $this->generateSummary($reportData, $period, $startDate, $endDate);
        $summaryFilename = "productivity_summary_{$period}_" . now()->format('Y-m-d_H-i-s') . '.txt';
        Storage::put("reports/{$summaryFilename}", $summary);

        $this->info("Summary saved: storage/app/reports/{$summaryFilename}");

        if ($sendEmail) {
            $this->sendEmailReports($filename, $summaryFilename, $period);
        }

        $this->info('Productivity reports generated successfully!');
        return 0;
    }

    private function generateProductivityData($startDate, $endDate)
    {
        $users = User::where('role', '!=', 'admin')->get();

        return $users->map(function ($user) use ($startDate, $endDate) {
            $sessions = TimeSession::where('user_id', $user->id)
                ->whereBetween('start_time', [$startDate, $endDate])
                ->get();

            $totalActive = $sessions->sum('total_active_minutes');
            $totalBreak = $sessions->sum('break_minutes');
            $totalLunch = $sessions->sum('lunch_minutes');
            $totalSessionTime = $totalActive + $totalBreak + $totalLunch;

            return [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'email' => $user->email,
                'total_active_minutes' => $totalActive,
                'total_break_minutes' => $totalBreak,
                'total_lunch_minutes' => $totalLunch,
                'total_session_minutes' => $totalSessionTime,
                'utilization_percentage' => $totalSessionTime > 0 ? round(($totalActive / $totalSessionTime) * 100, 2) : 0,
                'total_sessions' => $sessions->count(),
                'avg_session_duration' => $sessions->count() > 0 ? round($totalSessionTime / $sessions->count(), 2) : 0,
            ];
        });
    }

    private function generateCsvReport($data, $period, $startDate, $endDate)
    {
        $headers = [
            'User Name',
            'Email',
            'Total Active Hours',
            'Total Break Hours',
            'Total Lunch Hours',
            'Total Session Hours',
            'Utilization %',
            'Total Sessions',
            'Avg Session Duration (min)',
            'Report Period',
            'Generated At'
        ];

        $csv = implode(',', array_map(function($header) {
            return '"' . str_replace('"', '""', $header) . '"';
        }, $headers)) . "\n";

        foreach ($data as $row) {
            $csvRow = [
                $row['user_name'],
                $row['email'],
                round($row['total_active_minutes'] / 60, 2),
                round($row['total_break_minutes'] / 60, 2),
                round($row['total_lunch_minutes'] / 60, 2),
                round($row['total_session_minutes'] / 60, 2),
                $row['utilization_percentage'],
                $row['total_sessions'],
                $row['avg_session_duration'],
                ucfirst($period) . ' (' . $startDate->format('M d') . ' - ' . $endDate->format('M d, Y') . ')',
                now()->format('Y-m-d H:i:s')
            ];

            $csv .= implode(',', array_map(function($field) {
                return '"' . str_replace('"', '""', $field) . '"';
            }, $csvRow)) . "\n";
        }

        return $csv;
    }

    private function generateSummary($data, $period, $startDate, $endDate)
    {
        $totalUsers = $data->count();
        $avgUtilization = $data->avg('utilization_percentage');
        $totalSessions = $data->sum('total_sessions');
        $totalActiveHours = $data->sum('total_active_minutes') / 60;

        $topPerformer = $data->sortByDesc('utilization_percentage')->first();
        $lowPerformer = $data->sortBy('utilization_percentage')->first();

        $summary = "TTMS Productivity Report Summary\n";
        $summary .= "================================\n\n";
        $summary .= "Report Period: " . ucfirst($period) . " (" . $startDate->format('M d') . " - " . $endDate->format('M d, Y') . ")\n";
        $summary .= "Generated At: " . now()->format('Y-m-d H:i:s') . "\n\n";
        $summary .= "Overall Statistics:\n";
        $summary .= "- Total Users: {$totalUsers}\n";
        $summary .= "- Average Utilization: " . round($avgUtilization, 2) . "%\n";
        $summary .= "- Total Sessions: {$totalSessions}\n";
        $summary .= "- Total Active Hours: " . round($totalActiveHours, 2) . "\n\n";

        if ($topPerformer) {
            $summary .= "Top Performer:\n";
            $summary .= "- Name: {$topPerformer['user_name']}\n";
            $summary .= "- Utilization: {$topPerformer['utilization_percentage']}%\n";
            $summary .= "- Active Hours: " . round($topPerformer['total_active_minutes'] / 60, 2) . "\n\n";
        }

        if ($lowPerformer && $totalUsers > 1) {
            $summary .= "Areas for Improvement:\n";
            $summary .= "- User: {$lowPerformer['user_name']}\n";
            $summary .= "- Utilization: {$lowPerformer['utilization_percentage']}%\n";
            $summary .= "- Active Hours: " . round($lowPerformer['total_active_minutes'] / 60, 2) . "\n\n";
        }

        $summary .= "Detailed breakdown by user:\n";
        foreach ($data as $user) {
            $summary .= "- {$user['user_name']}: {$user['utilization_percentage']}% utilization, " .
                       round($user['total_active_minutes'] / 60, 2) . " hours active\n";
        }

        return $summary;
    }

    private function sendEmailReports($csvFilename, $summaryFilename, $period)
    {
        // Get admin users
        $admins = User::where('role', 'admin')->get();

        if ($admins->isEmpty()) {
            $this->warn('No admin users found to send reports to.');
            return;
        }

        // For now, just log that we would send emails
        // In a real implementation, you would use Laravel's Mail system
        $this->info('Email functionality not implemented yet. Would send reports to:');
        foreach ($admins as $admin) {
            $this->info("- {$admin->email}");
        }
    }
}
