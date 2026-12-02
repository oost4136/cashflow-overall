<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Sign in');
    }

    public function test_register_page_loads(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Create Account');
        $response->assertSee('name="username"', false);
    }

    public function test_register_creates_user_and_wallet(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'username' => 'testuser',
        ]);
        $this->assertDatabaseHas('wallets', [
            'user_id' => User::where('email', 'test@example.com')->first()->id,
        ]);
    }

    public function test_register_auto_verifies_and_redirects_to_tour(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('tour.show', 'welcome-to-cashflow'));
        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_without_email_creates_user(): void
    {
        $response = $this->post('/register', [
            'name' => 'Phone User',
            'username' => 'phoneuser',
            'phone' => '08012345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('tour.show', 'welcome-to-cashflow'));
        $this->assertDatabaseHas('users', [
            'username' => 'phoneuser',
            'phone' => '08012345678',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'phoneuser']);
    }

    public function test_register_requires_unique_username(): void
    {
        User::factory()->create(['username' => 'takenname']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'username' => 'takenname',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'username' => 'testuser',
            'password' => 'password',
        ]);
        Wallet::create(['user_id' => $user->id]);

        $response = $this->post('/login', [
            'login' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_username(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'username' => 'testuser',
            'password' => 'password',
        ]);
        Wallet::create(['user_id' => $user->id]);

        $response = $this->post('/login', [
            'login' => 'testuser',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_phone(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'phone' => '08012345678',
            'password' => 'password',
        ]);
        Wallet::create(['user_id' => $user->id]);

        $response = $this->post('/login', [
            'login' => '08012345678',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_invalid_credentials_fails(): void
    {
        $response = $this->post('/login', [
            'login' => 'nobody@example.com',
            'password' => 'wrong',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_with_unknown_user_fails(): void
    {
        $response = $this->post('/login', [
            'login' => 'unknownuser',
            'password' => 'wrong',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_unverified_user_can_access_dashboard(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
        ]);
        Wallet::create(['user_id' => $user->id]);

        $this->actingAs($user);
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
    }

    public function test_unverified_user_can_access_payments(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
        ]);
        Wallet::create(['user_id' => $user->id]);

        $this->actingAs($user);
        $response = $this->get('/wallet/target-savings');
        $response->assertStatus(200);
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);

        $this->actingAs($user);
        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
