<?php

namespace Tests\Feature;

use App\Models\TimeSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeSessionTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    public function test_user_can_start_session()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/start');

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'session' => ['id', 'user_id', 'start_time', 'total_active_minutes'],
                     'message'
                 ]);

        $this->assertDatabaseHas('time_sessions', [
            'user_id' => $this->user->id,
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);
    }

    public function test_user_cannot_start_multiple_sessions()
    {
        TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now(),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/start');

        $response->assertStatus(400)
                 ->assertJson(['message' => 'You already have an active session']);
    }

    public function test_user_can_end_session()
    {
        $session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now()->subMinutes(60),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/end');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'session' => ['id', 'end_time', 'total_active_minutes'],
                     'message'
                 ]);

        $this->assertDatabaseHas('time_sessions', [
            'id' => $session->id,
            'total_active_minutes' => 60,
        ]);
    }

    public function test_end_session_fails_if_no_active_session()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/end');

        $response->assertStatus(404)
                 ->assertJson(['message' => 'No active session found']);
    }

    public function test_session_end_requires_authentication()
    {
        $response = $this->postJson('/api/session/end');

        $response->assertStatus(401);
    }

    public function test_automated_lunch_deduction_for_long_sessions()
    {
        // Create a session that started 5 hours ago (300 minutes)
        $session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now()->subMinutes(300),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/end');

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Session ended successfully. Auto-deducted 60 minutes for lunch.',
                     'auto_lunch_deducted' => true
                 ]);

        // Verify lunch minutes were added and total active time calculated correctly
        // Session duration: 300 minutes
        // Lunch deducted: 60 minutes
        // Expected active time: 300 - 60 = 240 minutes
        $this->assertDatabaseHas('time_sessions', [
            'id' => $session->id,
            'lunch_minutes' => 60,
            'total_active_minutes' => 240,
        ]);
    }

    public function test_no_lunch_deduction_for_short_sessions()
    {
        // Create a session that started 2 hours ago (120 minutes) - too short for auto lunch
        $session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now()->subMinutes(120),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 0,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/end');

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Session ended successfully',
                     'auto_lunch_deducted' => false
                 ]);

        // Verify no lunch was deducted
        $this->assertDatabaseHas('time_sessions', [
            'id' => $session->id,
            'lunch_minutes' => 0,
            'total_active_minutes' => 120,
        ]);
    }

    public function test_no_lunch_deduction_if_lunch_already_logged()
    {
        // Create a session that started 5 hours ago
        $session = TimeSession::create([
            'user_id' => $this->user->id,
            'start_time' => now()->subMinutes(300),
            'total_active_minutes' => 0,
            'break_minutes' => 0,
            'lunch_minutes' => 30, // Lunch already logged
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/session/end');

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Session ended successfully',
                     'auto_lunch_deducted' => false
                 ]);

        // Verify no additional lunch was deducted
        $this->assertDatabaseHas('time_sessions', [
            'id' => $session->id,
            'lunch_minutes' => 30, // Should remain 30
            'total_active_minutes' => 300 - 30, // 270 minutes
        ]);
    }
}