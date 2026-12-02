<?php

namespace Tests\Feature\Api;

use App\Models\BankAccount;
use App\Models\PaymentAccount;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Wallet::create(['user_id' => $this->user->id, 'available_balance' => 50000]);
        $this->token = $this->user->createToken('test', ['member'], now()->addDay())->plainTextToken;
    }

    private function api()
    {
        return $this->withToken($this->token);
    }

    public function test_wallet_overview_returns_balances(): void
    {
        $this->api()->getJson('/api/v1/wallet')
            ->assertOk()
            ->assertJsonPath('wallet.available_balance', 50000)
            ->assertJsonStructure(['wallet' => ['total_balance', 'virtual_account'], 'recent_transactions', 'pending_withdrawal']);
    }

    public function test_funding_page_lists_active_payment_accounts(): void
    {
        PaymentAccount::create([
            'bank_name' => 'GTBank',
            'account_name' => 'CashFlow',
            'account_number' => '0123456789',
            'is_active' => true,
        ]);

        $this->api()->getJson('/api/v1/wallet/fund')
            ->assertOk()
            ->assertJsonCount(1, 'payment_accounts');
    }

    public function test_member_can_submit_funding_request(): void
    {
        $account = PaymentAccount::create([
            'bank_name' => 'GTBank',
            'account_name' => 'CashFlow',
            'account_number' => '0123456789',
            'is_active' => true,
        ]);

        $this->api()->postJson('/api/v1/wallet/fund', [
            'amount' => 5000,
            'payment_account_id' => $account->id,
            'reference' => 'BANK-REF-1',
        ])->assertCreated()->assertJsonPath('funding_request.status', 'pending');

        $this->assertDatabaseHas('funding_requests', [
            'wallet_id' => $this->user->wallet->id,
            'amount' => 5000,
            'status' => 'pending',
        ]);
    }

    public function test_bank_account_crud_and_default_switch(): void
    {
        $first = $this->api()->postJson('/api/v1/wallet/bank-accounts', [
            'bank_name' => 'GTBank',
            'account_name' => 'Api User',
            'account_number' => '0123456789',
        ])->assertCreated()->json('bank_account');

        $this->assertTrue($first['is_default']);

        $second = $this->api()->postJson('/api/v1/wallet/bank-accounts', [
            'bank_name' => 'Access Bank',
            'account_name' => 'Api User',
            'account_number' => '9876543210',
        ])->assertCreated()->json('bank_account');

        $this->assertFalse($second['is_default']);

        $this->api()->postJson('/api/v1/wallet/bank-accounts/'.$second['id'].'/default')
            ->assertOk()
            ->assertJsonPath('bank_account.is_default', true);

        $this->api()->deleteJson('/api/v1/wallet/bank-accounts/'.$first['id'])->assertOk();

        $this->assertDatabaseMissing('bank_accounts', ['id' => $first['id']]);
        $this->assertTrue(BankAccount::find($second['id'])->is_default);
    }

    public function test_withdrawal_request_debits_wallet(): void
    {
        $bank = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Api User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->api()->postJson('/api/v1/wallet/withdraw', [
            'amount' => 20000,
            'bank_account_id' => $bank->id,
        ])->assertCreated()->assertJsonPath('withdrawal_request.status', 'pending');

        $this->assertEquals(30000, (float) $this->user->wallet->refresh()->available_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $this->user->wallet->id,
            'type' => 'debit',
            'amount' => 20000,
        ]);
    }

    public function test_withdrawal_rejects_insufficient_balance_and_foreign_accounts(): void
    {
        $foreignBank = BankAccount::create([
            'user_id' => User::factory()->create()->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Someone Else',
            'account_number' => '0123456789',
        ]);

        $this->api()->postJson('/api/v1/wallet/withdraw', [
            'amount' => 20000,
            'bank_account_id' => $foreignBank->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['bank_account_id']);

        $ownBank = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Api User',
            'account_number' => '0123456789',
        ]);

        $this->api()->postJson('/api/v1/wallet/withdraw', [
            'amount' => 999999,
            'bank_account_id' => $ownBank->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_second_pending_withdrawal_is_rejected(): void
    {
        $bank = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Api User',
            'account_number' => '0123456789',
        ]);

        $this->api()->postJson('/api/v1/wallet/withdraw', [
            'amount' => 1000,
            'bank_account_id' => $bank->id,
        ])->assertCreated();

        $this->api()->postJson('/api/v1/wallet/withdraw', [
            'amount' => 1000,
            'bank_account_id' => $bank->id,
        ])->assertStatus(422);
    }
}
