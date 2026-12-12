<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->getJson('/api/v1/admin/dashboard')
            ->assertUnauthorized();
    }

    public function test_reader_cannot_access_admin_dashboard(): void
    {
        $reader = User::factory()->create();

        $reader->role = User::ROLE_READER;
        $reader->save();

        $this->actingAs($reader, 'web')
            ->getJson('/api/v1/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create();

        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($admin, 'web')
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJson([
                'message' => 'Welcome to the administration area.',
                'user' => $admin->name,
                'role' => User::ROLE_ADMIN,
            ]);
    }
}
