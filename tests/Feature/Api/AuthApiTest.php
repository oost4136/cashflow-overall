<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_config_endpoints_are_public(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok']);
        $this->getJson('/api/v1/config')->assertOk();
    }

    public function test_register_creates_user_wallet_and_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Api User',
            'username' => 'apiuser',
            'email' => 'api@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'pixel-test',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['user' => ['id', 'username'], 'token', 'token_type', 'expires_at']);

        $this->assertDatabaseHas('users', ['username' => 'apiuser']);
        $this->assertDatabaseHas('wallets', ['user_id' => User::where('username', 'apiuser')->value('id')]);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_register_validates_required_fields(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'username', 'password']);
    }

    public function test_login_with_username_returns_token(): void
    {
        $user = User::factory()->create(['username' => 'loginuser', 'password' => 'password123']);
        Wallet::create(['user_id' => $user->id]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'loginuser',
            'password' => 'password123',
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'user' => ['id']]);
    }

    public function test_login_with_wrong_password_returns_422(): void
    {
        User::factory()->create(['username' => 'loginuser', 'password' => 'password123']);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'loginuser',
            'password' => 'wrong-password',
        ])->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_member_token_can_access_me_and_logout(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);
        $token = $user->createToken('test', ['member'], now()->addDay())->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.username', $user->username);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_two_factor_challenge_token_cannot_access_member_routes(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('2fa', ['2fa-challenge'], now()->addMinutes(5))->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_login_and_verify_two_factor_flow(): void
    {
        $google2fa = new Google2FA;
        $user = User::factory()->create([
            'password' => 'password123',
            'two_factor_secret' => $google2fa->generateSecretKey(),
            'two_factor_confirmed_at' => now(),
        ]);
        Wallet::create(['user_id' => $user->id]);

        $login = $this->postJson('/api/v1/auth/login', [
            'login' => $user->username,
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonPath('two_factor_required', true);
        $challengeToken = $login->json('challenge_token');
        $this->assertNotEmpty($challengeToken);

        $verify = $this->withToken($challengeToken)->postJson('/api/v1/auth/2fa/verify', [
            'code' => $google2fa->getCurrentOtp($user->two_factor_secret),
        ]);

        $verify->assertOk()->assertJsonStructure(['token', 'user']);
        $this->assertDatabaseMissing('personal_access_tokens', ['name' => '2fa-challenge']);
    }

    public function test_update_profile_and_password(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        Wallet::create(['user_id' => $user->id]);
        $token = $user->createToken('test', ['member'], now()->addDay())->plainTextToken;

        $this->withToken($token)->putJson('/api/v1/profile', [
            'name' => 'New Name',
            'username' => $user->username,
            'email' => $user->email,
        ])->assertOk()->assertJsonPath('user.name', 'New Name');

        $this->withToken($token)->putJson('/api/v1/profile/password', [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk();

        $this->assertTrue(\Hash::check('newpassword123', $user->refresh()->password));
    }

    public function test_bvn_verification_stores_hash(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);
        $token = $user->createToken('test', ['member'], now()->addDay())->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/profile/bvn', ['bvn' => '12345678901'])
            ->assertOk();

        $this->assertNotNull($user->refresh()->bvn_hash);
        $this->assertTrue($user->hasVerifiedBvn());

        $this->withToken($token)->postJson('/api/v1/profile/bvn', ['bvn' => '12345678901'])
            ->assertStatus(422);
    }
}
