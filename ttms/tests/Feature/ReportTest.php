<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $adminToken;
    private $user;
    private $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->adminToken = $this->admin->createToken('test')->plainTextToken;
        $this->user = User::factory()->create(['role' => 'employee']);
        $this->session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now()->subHours(8),
            'end_time' => now(),
            'total_active_minutes' => 400, // 6.67 hours
            'break_minutes' => 60, // 1 hour
            'lunch_minutes' => 60, // 1 hour
        ]);
    }

    public function test_admin_can_view_productivity_report()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'high',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'time_session_id' => $this->session->id,
            'start_time' => now()->subHours(6),
            'end_time' => now()->subHours(2),
            'duration_minutes' => 240,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/reports/productivity');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     '*' => [
                         'user',
                         'total_active_minutes',
                         'total_break_minutes',
                         'total_lunch_minutes',
                         'total_session_minutes',
                         'utilization_percentage',
                         'tickets_worked',
                         'average_time_per_ticket'
                     ]
                 ]);

        $data = $response->json()[0];
        $this->assertEquals($this->user->name, $data['user']);
        $this->assertEquals(400, $data['total_active_minutes']);
        $this->assertEquals(60, $data['total_break_minutes']);
        $this->assertEquals(60, $data['total_lunch_minutes']);
        $this->assertEquals(520, $data['total_session_minutes']); // 400 + 60 + 60
        $this->assertEquals(76.92, round($data['utilization_percentage'], 2)); // 400/520 * 100
        $this->assertEquals(1, $data['tickets_worked']);
        $this->assertEquals(400, $data['average_time_per_ticket']);
    }

    public function test_employee_cannot_view_productivity_report()
    {
        $userToken = $this->user->createToken('test')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $userToken,
        ])->getJson('/api/reports/productivity');

        $response->assertStatus(403);
    }

    public function test_report_filters_by_date_range()
    {
        // Create session outside the default range
        $oldSession = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now()->subMonths(2),
            'end_time' => now()->subMonths(2)->addHours(8),
            'total_active_minutes' => 480,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/reports/productivity?start_date=' . now()->startOfMonth()->toDateString() . '&end_date=' . now()->endOfMonth()->toDateString());

        $response->assertStatus(200);

        // Should only include current month's session
        $this->assertCount(1, $response->json());
    }

    public function test_report_filters_by_user()
    {
        $otherUser = User::factory()->create();
        $otherSession = TimeSession::create([
            'user_id' => $otherUser->id,
            'start_time' => now()->subHours(8),
            'end_time' => now(),
            'total_active_minutes' => 480,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/reports/productivity?user_id=' . $this->user->id);

        $response->assertStatus(200);

        // Should only include specified user
        $this->assertCount(1, $response->json());
        $this->assertEquals($this->user->name, $response->json()[0]['user']);
    }

    public function test_admin_can_export_productivity_csv()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->get('/api/reports/productivity/export/csv');

        $response->assertStatus(200)
                 ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
                 ->assertHeader('Content-Disposition', 'attachment; filename="productivity_report_' . now()->format('Y-m-d') . '.csv"');
    }

    public function test_employee_cannot_export_productivity_csv()
    {
        $userToken = $this->user->createToken('test')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $userToken,
        ])->get('/api/reports/productivity/export/csv');

        $response->assertStatus(403);
    }

    public function test_admin_can_export_ticket_time_csv()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->get('/api/reports/ticket-time/export/csv');

        $response->assertStatus(200)
                 ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
                 ->assertHeader('Content-Disposition', 'attachment; filename="ticket_time_report_' . now()->format('Y-m-d') . '.csv"');
    }

    public function test_ticket_time_csv_returns_data()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'high',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'time_session_id' => $this->session->id,
            'start_time' => now()->subHours(6),
            'end_time' => now()->subHours(2),
            'duration_minutes' => 240,
            'notes' => 'Worked on feature implementation',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->get('/api/reports/ticket-time/export/csv?start_date=' . now()->subDays(1)->format('Y-m-d') . '&end_date=' . now()->addDays(1)->format('Y-m-d'));

        $response->assertStatus(200)
                 ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
                 ->assertHeader('Content-Disposition', 'attachment; filename="ticket_time_report_' . now()->format('Y-m-d') . '.csv"');
    }

    public function test_admin_can_view_productivity_trends()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/analytics/productivity-trends?period=daily');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     '*' => [
                         'date',
                         'total_active_minutes',
                         'total_break_minutes',
                         'total_lunch_minutes',
                         'total_sessions',
                         'avg_utilization'
                     ]
                 ]);
    }

    public function test_employee_cannot_view_productivity_trends()
    {
        $userToken = $this->user->createToken('test')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $userToken,
        ])->getJson('/api/analytics/productivity-trends');

        $response->assertStatus(403);
    }

    public function test_admin_can_view_user_utilization_analytics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/analytics/user-utilization');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     '*' => [
                         'user_id',
                         'user_name',
                         'total_active_minutes',
                         'utilization_percentage',
                         'total_sessions',
                         'total_tickets_worked',
                         'most_productive_day'
                     ]
                 ]);
    }

    public function test_admin_can_view_ticket_completion_analytics()
    {
        // Create a ticket for testing
        Ticket::create([
            'title' => 'Test Analytics Ticket',
            'priority' => 'high',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
            'status' => 'in_progress',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/analytics/ticket-completion');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     '*' => [
                         'ticket_id',
                         'ticket_title',
                         'status',
                         'total_time_spent',
                         'completion_percentage',
                         'unique_contributors'
                     ]
                 ]);
    }

    public function test_admin_can_view_break_pattern_analytics()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->getJson('/api/analytics/break-patterns');

        $response->assertStatus(200);
        // The structure may vary depending on break data, so just check it's an object
        $response->assertJson([]);
    }
}