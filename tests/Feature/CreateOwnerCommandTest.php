<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_tenant_branch_and_owner_without_demo_data(): void
    {
        $this->artisan('sabora:create-owner', ['--restaurant' => 'Mi Restaurante', '--name' => 'Dueña', '--email' => 'duena@example.test'])
            ->expectsQuestion('Contrasena (minimo 12 caracteres)', 'una-clave-larga-123')
            ->assertSuccessful();

        $owner = User::query()->where('email', 'duena@example.test')->firstOrFail();
        $this->assertTrue($owner->hasRole('tenant_admin'));
        $this->assertNotNull($owner->branch_id);
        $this->assertDatabaseMissing('users', ['email' => 'superadmin@sabora.test']);
    }

    public function test_rejects_short_password(): void
    {
        $this->artisan('sabora:create-owner', ['--restaurant' => 'X', '--name' => 'Y', '--email' => 'y@example.test'])
            ->expectsQuestion('Contrasena (minimo 12 caracteres)', 'corta')
            ->assertFailed();
    }
}
