<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected string $secret = 'test-webhook-secret';

    protected string $username = 'kuda-user';

    protected string $password = 'kuda-pass';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.kuda.webhook_secret' => $this->secret,
            'services.kuda.webhook_username' => $this->username,
            'services.kuda.webhook_password' => $this->password,
        ]);
    }

    /**
     * Build a payload + headers with a valid HMAC-SHA512 signature.
     */
    protected function signedPayload(array $payload, ?string $signatureOverride = null): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'x-kuda-signature' => $signatureOverride ?? hash_hmac('sha512', json_encode($payload), $this->secret),
            'username' => $this->username,
            'password' => base64_encode($this->password),
        ];

        return [$payload, $headers];
    }

    protected function createWallet(string $accountNumber = '2011223344'): Wallet
    {
        $user = User::factory()->create();

        return Wallet::factory()->create([
            'user_id' => $user->id,
            'virtual_account_number' => $accountNumber,
            'available_balance' => 0,
        ]);
    }

    public function test_credits_wallet_on_valid_signed_webhook(): void
    {
        $wallet = $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
            'reference' => 'KUDA_TEST_001',
        ]);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertOk()->assertJson(['status' => 'success']);
        $this->assertEquals(5000, (float) $wallet->fresh()->available_balance);

        $transaction = Transaction::where('reference', 'KUDA_TEST_001')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('credit', $transaction->type);
        $this->assertEquals(5000, (float) $transaction->amount);
    }

    public function test_accepts_credentials_configured_in_admin_settings(): void
    {
        config([
            'services.kuda.webhook_secret' => null,
            'services.kuda.webhook_username' => null,
            'services.kuda.webhook_password' => null,
        ]);

        Setting::set('kuda_webhook_secret', $this->secret);
        Setting::set('kuda_webhook_username', $this->username);
        Setting::set('kuda_webhook_password', $this->password);

        $wallet = $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
            'reference' => 'KUDA_TEST_SETTINGS',
        ]);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertOk()->assertJson(['status' => 'success']);
        $this->assertEquals(5000, (float) $wallet->fresh()->available_balance);
    }

    public function test_rejects_when_webhook_secret_is_not_configured(): void
    {
        config(['services.kuda.webhook_secret' => null]);
        $wallet = $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
        ]);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(401);
        $this->assertEquals(0, (float) $wallet->fresh()->available_balance);
    }

    public function test_rejects_when_credentials_are_not_configured(): void
    {
        config(['services.kuda.webhook_username' => null, 'services.kuda.webhook_password' => null]);
        $wallet = $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
        ]);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(401);
        $this->assertEquals(0, (float) $wallet->fresh()->available_balance);
    }

    public function test_rejects_invalid_signature(): void
    {
        $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
        ], 'deadbeef');

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(401);
    }

    public function test_rejects_missing_signature_header(): void
    {
        $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
        ]);
        unset($headers['x-kuda-signature']);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(401);
    }

    public function test_rejects_invalid_credentials(): void
    {
        $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
        ]);
        $headers['password'] = base64_encode('wrong-password');

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(401);
    }

    public function test_duplicate_reference_is_idempotent(): void
    {
        $wallet = $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 5000,
            'reference' => 'KUDA_DUP_001',
        ]);

        $this->postJson('/kuda/webhook', $payload, $headers)->assertOk();
        $second = $this->postJson('/kuda/webhook', $payload, $headers);

        $second->assertOk()->assertJson(['status' => 'success', 'message' => 'Already processed']);
        $this->assertEquals(5000, (float) $wallet->fresh()->available_balance);
        $this->assertEquals(1, Transaction::where('reference', 'KUDA_DUP_001')->count());
    }

    public function test_returns_404_for_unknown_virtual_account(): void
    {
        $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '9999999999',
            'amount' => 5000,
        ]);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(404);
    }

    public function test_rejects_zero_or_negative_amount(): void
    {
        $this->createWallet();
        [$payload, $headers] = $this->signedPayload([
            'accountNumber' => '2011223344',
            'amount' => 0,
        ]);

        $response = $this->postJson('/kuda/webhook', $payload, $headers);

        $response->assertStatus(400);
    }
}
