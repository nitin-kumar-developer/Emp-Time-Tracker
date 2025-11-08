<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_correct_fillable_attributes()
    {
        $user = new User();
        $expectedFillable = ['name', 'email', 'password', 'role', 'status'];

        $this->assertEquals($expectedFillable, $user->getFillable());
    }

    public function test_user_has_correct_hidden_attributes()
    {
        $user = new User();
        $expectedHidden = ['password', 'remember_token'];

        $this->assertEquals($expectedHidden, $user->getHidden());
    }

    public function test_user_has_correct_casts()
    {
        $user = new User();
        $casts = $user->getCasts();

        $this->assertArrayHasKey('email_verified_at', $casts);
        $this->assertArrayHasKey('password', $casts);
        $this->assertArrayHasKey('id', $casts);
        $this->assertEquals('datetime', $casts['email_verified_at']);
        $this->assertEquals('hashed', $casts['password']);
        $this->assertEquals('int', $casts['id']);
    }

    public function test_user_role_defaults_to_employee()
    {
        $user = User::factory()->create();

        $this->assertEquals('employee', $user->role);
    }

    public function test_user_can_create_token()
    {
        $user = User::factory()->create();

        $token = $user->createToken('test');

        $this->assertNotNull($token);
        $this->assertIsString($token->plainTextToken);
    }
}