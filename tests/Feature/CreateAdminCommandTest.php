<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_be_created_from_command_line(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Admin BRMP',
            '--email' => 'admin@brmp.test',
            '--password' => 'password123',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'name' => 'Admin BRMP',
            'email' => 'admin@brmp.test',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertNotNull(User::where('email', 'admin@brmp.test')->value('email_verified_at'));
    }
}
