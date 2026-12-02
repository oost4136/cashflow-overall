<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Wallet::create(['user_id' => $this->user->id, 'available_balance' => 100000]);
    }

    public function test_wallet_index_loads(): void
    {
        $this->actingAs($this->user);
        $response = $this->get('/wallet');
        $response->assertStatus(200);
    }

    public function test_wallet_fund_page_loads(): void
    {
        $this->actingAs($this->user);
        $response = $this->get('/wallet/fund');
        $response->assertStatus(200);
    }

    public function test_wallet_transactions_page_loads(): void
    {
        $this->actingAs($this->user);
        $response = $this->get('/wallet/transactions');
        $response->assertStatus(200);
    }

    public function test_deposit_target_savings(): void
    {
        $this->actingAs($this->user);
        $response = $this->post('/wallet/target-savings/deposit', ['amount' => 10000]);
        $response->assertRedirect();

        $this->user->wallet->refresh();
        $this->assertEquals(90000, (float) $this->user->wallet->available_balance);
        $this->assertEquals(10000, (float) $this->user->wallet->target_savings_balance);
    }

    public function test_withdraw_target_savings(): void
    {
        $this->user->wallet->targetSavingsDeposit(10000);
        $this->user->wallet->save();

        $this->actingAs($this->user);
        $response = $this->post('/wallet/target-savings/withdraw', ['amount' => 5000]);
        $response->assertRedirect();

        $this->user->wallet->refresh();
        $this->assertEquals(5000, (float) $this->user->wallet->target_savings_balance);
    }

    public function test_deposit_safelock(): void
    {
        $this->actingAs($this->user);
        $response = $this->post('/wallet/safelock/deposit', [
            'amount' => 20000,
            'lock_period' => 30,
        ]);
        $response->assertRedirect();

        $this->user->wallet->refresh();
        $this->assertEquals(80000, (float) $this->user->wallet->available_balance);
        $this->assertEquals(20000, (float) $this->user->wallet->safelock_balance);
        $this->assertNotNull($this->user->wallet->safelock_locked_until);
    }

    public function test_withdraw_safelock_when_unlocked(): void
    {
        $this->user->wallet->safelockDeposit(20000, 30);
        $this->user->wallet->safelock_locked_until = now()->subDay();
        $this->user->wallet->save();

        $this->actingAs($this->user);
        $response = $this->post('/wallet/safelock/withdraw', ['amount' => 20000]);
        $response->assertRedirect();

        $this->user->wallet->refresh();
        $this->assertEquals(100000, (float) $this->user->wallet->available_balance);
    }

    public function test_withdraw_safelock_when_locked_fails(): void
    {
        $this->user->wallet->safelockDeposit(20000, 30);
        $this->user->wallet->save();

        $this->actingAs($this->user);
        $response = $this->post('/wallet/safelock/withdraw', ['amount' => 20000]);
        $response->assertSessionHas('error');
    }

    public function test_deposit_asset_savings(): void
    {
        $this->actingAs($this->user);
        $response = $this->post('/wallet/asset-savings/deposit', ['amount' => 15000]);
        $response->assertRedirect();

        $this->user->wallet->refresh();
        $this->assertEquals(85000, (float) $this->user->wallet->available_balance);
        $this->assertEquals(15000, (float) $this->user->wallet->asset_savings_balance);
    }

    public function test_withdraw_asset_savings(): void
    {
        $this->user->wallet->assetSavingsDeposit(15000);
        $this->user->wallet->save();

        $this->actingAs($this->user);
        $response = $this->post('/wallet/asset-savings/withdraw', ['amount' => 10000]);
        $response->assertRedirect();

        $this->user->wallet->refresh();
        $this->assertEquals(5000, (float) $this->user->wallet->asset_savings_balance);
    }

    public function test_insufficient_funds_target_savings(): void
    {
        $this->actingAs($this->user);
        $response = $this->post('/wallet/target-savings/withdraw', ['amount' => 999999]);
        $response->assertSessionHas('error');
    }
}
