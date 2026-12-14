<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeaders([
            'Origin' => 'http://localhost:4200',
            'Referer' => 'http://localhost:4200',
        ]);
    }

    public function test_visitor_can_register_as_reader(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Reader',
            'email' => 'reader@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.name', 'Test Reader')
            ->assertJsonPath('user.email', 'reader@example.com')
            ->assertJsonPath('user.role', User::ROLE_READER);

        $this->assertDatabaseHas('users', [
            'email' => 'reader@example.com',
            'role' => User::ROLE_READER,
        ]);

        $this->assertAuthenticatedAs(
            User::where('email', 'reader@example.com')->first(),
            'web'
        );
    }

    public function test_registration_does_not_allow_role_escalation(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Malicious User',
            'email' => 'malicious@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'role' => User::ROLE_ADMIN,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('user.role', User::ROLE_READER);

        $this->assertDatabaseHas('users', [
            'email' => 'malicious@example.com',
            'role' => User::ROLE_READER,
        ]);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertUnprocessable();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_rejects_invalid_data(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'email',
                'password',
            ]);

        $this->assertDatabaseCount('users', 0);
    }
}
