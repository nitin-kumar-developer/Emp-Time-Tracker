<?php

namespace Tests\Feature;

use App\Models\BreakLog;
use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreakTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $token;
    private $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;
        $this->session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now(),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);
    }

    public function test_user_can_start_break()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/start', [
            'type' => 'break',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id', 'time_session_id', 'type', 'start_time'
                 ]);

        $this->assertDatabaseHas('break_logs', [
            'time_session_id' => $this->session->id,
            'type' => 'break',
        ]);
    }

    public function test_break_start_validation_fails()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/start', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('type');
    }

    public function test_break_start_fails_without_active_session()
    {
        $this->session->delete();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/start', [
            'type' => 'break',
        ]);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'No active time session']);
    }

    public function test_cannot_start_multiple_breaks()
    {
        BreakLog::create([
            'time_session_id' => $this->session->id,
            'type' => 'break',
            'start_time' => now(),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/start', [
            'type' => 'lunch',
        ]);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'There is already an ongoing break']);
    }

    public function test_user_can_end_break()
    {
        $break = BreakLog::create([
            'time_session_id' => $this->session->id,
            'type' => 'break',
            'start_time' => now()->subMinutes(15),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/end', [
            'break_id' => $break->id,
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'id', 'end_time', 'duration_minutes'
                 ]);

        $this->assertDatabaseHas('break_logs', [
            'id' => $break->id,
            'duration_minutes' => -15,
        ]);

        $this->assertDatabaseHas('time_sessions', [
            'id' => $this->session->id,
            'break_minutes' => -15,
        ]);
    }

    public function test_end_break_validation_fails()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/end', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors('break_id');
    }

    public function test_cannot_end_already_ended_break()
    {
        $break = BreakLog::create([
            'time_session_id' => $this->session->id,
            'type' => 'break',
            'start_time' => now()->subMinutes(15),
            'end_time' => now(),
            'duration_minutes' => 15,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/break/end', [
            'break_id' => $break->id,
        ]);

        $response->assertStatus(400)
                 ->assertJson(['error' => 'Break already ended']);
    }

    public function test_user_can_view_own_breaks()
    {
        BreakLog::create([
            'time_session_id' => $this->session->id,
            'type' => 'break',
            'start_time' => now(),
            'end_time' => now()->addMinutes(10),
            'duration_minutes' => 10,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/breaks/' . $this->user->id);

        $response->assertStatus(200)
                 ->assertJsonCount(1);
    }

    public function test_employee_cannot_view_others_breaks()
    {
        $otherUser = User::factory()->create();
        $otherSession = TimeSession::create([
            'user_id' => $otherUser->id,
            'start_time' => now(),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        BreakLog::create([
            'time_session_id' => $otherSession->id,
            'type' => 'break',
            'start_time' => now(),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/breaks/' . $otherUser->id);

        $response->assertStatus(403);
    }

    public function test_admin_can_view_others_breaks()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $adminToken = $admin->createToken('test')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->getJson('/api/breaks/' . $this->user->id);

        $response->assertStatus(200);
    }
}