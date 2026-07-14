<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register_and_receive_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Abdullah Shahid',
            'email' => 'abdullah@example.test',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
            'device_name' => 'phpunit',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.email', 'abdullah@example.test')
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->assertDatabaseHas('users', ['email' => 'abdullah@example.test']);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'customer@example.test']);

        $this->postJson('/api/v1/auth/token', [
            'email' => 'customer@example.test',
            'password' => 'wrong-password',
            'device_name' => 'phpunit',
        ])->assertUnprocessable()
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }
}
