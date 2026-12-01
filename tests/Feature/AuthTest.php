<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_reachable_for_guests(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in to your workspace');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->operator()->create([
            'email' => 'operator@example.test',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'operator@example.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'someone@example.test',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'someone@example.test',
            'password' => 'not-the-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'suspended@example.test',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'suspended@example.test',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_api_login_returns_a_token_and_user(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'api-admin@example.test',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api-admin@example.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'api-admin@example.test')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token']);

        $token = $response->json('token');
        $this->assertNotEmpty($user->tokens);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out.');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_api_login_rejects_bad_credentials(): void
    {
        User::factory()->create([
            'email' => 'api-customer@example.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'api-customer@example.test',
            'password' => 'wrong',
        ])->assertStatus(401)->assertJsonPath('message', 'The provided credentials are incorrect.');
    }

    public function test_api_registers_customers_only(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New API Customer',
            'email' => 'new-api-customer@example.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'admin',
        ]);

        $response->assertCreated()->assertJsonPath('user.role', 'customer');
        $this->assertDatabaseHas('users', [
            'email' => 'new-api-customer@example.test',
            'role' => 'customer',
        ]);
    }
}
