<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketLog;
use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $admin;
    private $token;
    private $adminToken;
    private $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'employee']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->token = $this->user->createToken('test')->plainTextToken;
        $this->adminToken = $this->admin->createToken('test')->plainTextToken;
        $this->session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now(),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);
    }

    public function test_admin_can_create_ticket()
    {
        $project = Project::create([
            'name' => 'Test Project',
            'description' => 'Test Description',
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'manager_id' => $this->admin->id,
        ]);

        $ticketData = [
            'project_id' => $project->id,
            'title' => 'Test Ticket',
            'description' => 'Test Description',
            'type' => 'develop',
            'assigned_to' => $this->user->id,
            'priority' => 'high',
            'due_date' => now()->addDays(7)->toDateString(),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/tickets/create', $ticketData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id', 'title', 'description', 'priority'
                 ]);

        $this->assertDatabaseHas('tickets', [
            'title' => 'Test Ticket',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_employee_cannot_create_ticket()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/tickets/create', [
            'title' => 'Test Ticket',
            'type' => 'develop',
            'priority' => 'medium',
        ]);

        $response->assertStatus(403);
    }

    public function test_ticket_creation_validation_fails()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/tickets/create', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title', 'priority']);
    }

    public function test_admin_can_assign_ticket()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'type' => 'develop',
            'priority' => 'medium',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken,
        ])->postJson('/api/tickets/assign', [
            'ticket_id' => $ticket->id,
            'assigned_to' => $this->user->id,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'assigned_to' => $this->user->id,
        ]);
    }

    public function test_employee_cannot_assign_ticket()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/tickets/assign', [
            'ticket_id' => $ticket->id,
            'assigned_to' => $this->user->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_list_tickets()
    {
        Ticket::create([
            'title' => 'Ticket 1',
            'priority' => 'high',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tickets');

        $response->assertStatus(200)
                 ->assertJsonCount(1);
    }

    public function test_user_can_start_working_on_ticket()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/ticket/start', [
            'ticket_id' => $ticket->id,
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id', 'ticket_id', 'user_id', 'start_time'
                 ]);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'time_session_id' => $this->session->id,
        ]);
    }

    public function test_start_ticket_fails_without_active_session()
    {
        $this->session->delete();

        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/ticket/start', [
            'ticket_id' => $ticket->id,
        ]);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'No active time session']);
    }

    public function test_cannot_start_multiple_tickets_simultaneously()
    {
        $ticket1 = Ticket::create([
            'title' => 'Ticket 1',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        $ticket2 = Ticket::create([
            'title' => 'Ticket 2',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        TicketLog::create([
            'ticket_id' => $ticket1->id,
            'user_id' => $this->user->id,
            'time_session_id' => $this->session->id,
            'start_time' => now(),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/ticket/start', [
            'ticket_id' => $ticket2->id,
        ]);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'Already working on a ticket']);
    }

    public function test_user_can_stop_working_on_ticket()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        $log = TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'time_session_id' => $this->session->id,
            'start_time' => now()->subMinutes(30),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/ticket/stop', [
            'ticket_id' => $ticket->id,
            'notes' => 'Completed task',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'id', 'end_time', 'duration_minutes', 'notes'
                 ]);

        $this->assertDatabaseHas('ticket_logs', [
            'id' => $log->id,
            'duration_minutes' => -30,
            'notes' => 'Completed task',
        ]);

        $this->assertDatabaseHas('time_sessions', [
            'id' => $this->session->id,
            'total_active_minutes' => -30,
        ]);
    }

    public function test_stop_ticket_fails_if_not_working_on_it()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/ticket/stop', [
            'ticket_id' => $ticket->id,
        ]);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'No active work on this ticket']);
    }

    public function test_user_can_view_ticket_logs()
    {
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'assigned_to' => $this->user->id,
            'created_by' => $this->admin->id,
        ]);

        TicketLog::create([
            'ticket_id' => $ticket->id,
            'user_id' => $this->user->id,
            'time_session_id' => $this->session->id,
            'start_time' => now()->subMinutes(30),
            'end_time' => now(),
            'duration_minutes' => 30,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/ticket/logs/' . $ticket->id);

        $response->assertStatus(200)
                 ->assertJsonCount(1);
    }

    public function test_user_cannot_view_unauthorized_ticket_logs()
    {
        $otherUser = User::factory()->create();
        $ticket = Ticket::create([
            'title' => 'Test Ticket',
            'priority' => 'medium',
            'assigned_to' => $otherUser->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/ticket/logs/' . $ticket->id);

        $response->assertStatus(403);
    }
}