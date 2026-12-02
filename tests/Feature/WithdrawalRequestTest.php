<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Wallet::create(['user_id' => $this->user->id, 'available_balance' => 100000]);

        $this->admin = User::factory()->create(['role' => 'admin']);
        Wallet::create(['user_id' => $this->admin->id, 'available_balance' => 0]);
    }

    public function test_withdraw_page_loads(): void
    {
        BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->actingAs($this->user);
        $response = $this->get('/wallet/withdraw');
        $response->assertStatus(200);
        $response->assertSee('GTBank');
    }

    public function test_withdraw_page_requires_bank_account(): void
    {
        $this->actingAs($this->user);
        $response = $this->get('/wallet/withdraw');
        $response->assertStatus(200);
        $response->assertSee('No Bank Account Added');
    }

    public function test_member_can_submit_withdrawal_request(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->actingAs($this->user);
        $response = $this->post('/wallet/withdraw', [
            'amount' => 20000,
            'bank_account_id' => $bankAccount->id,
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $this->user->id,
            'amount' => 20000,
            'fee_percent' => 0,
            'fee_amount' => 0,
            'net_amount' => 20000,
            'status' => 'pending',
            'bank_name' => 'GTBank',
        ]);

        // Funds are held immediately
        $this->user->wallet->refresh();
        $this->assertEquals(80000, (float) $this->user->wallet->available_balance);

        // Debit transaction recorded
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $this->user->wallet->id,
            'type' => Transaction::TYPE_DEBIT,
            'amount' => 20000,
        ]);
    }

    public function test_withdrawal_fee_is_calculated(): void
    {
        Setting::set('withdrawal_fee_percent', 1.5);

        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->actingAs($this->user);
        $response = $this->post('/wallet/withdraw', [
            'amount' => 10000,
            'bank_account_id' => $bankAccount->id,
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $this->user->id,
            'amount' => 10000,
            'fee_percent' => 1.5,
            'fee_amount' => 150,
            'net_amount' => 9850,
        ]);
    }

    public function test_cannot_withdraw_more_than_balance(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->actingAs($this->user);
        $response = $this->from('/wallet/withdraw')->post('/wallet/withdraw', [
            'amount' => 200000,
            'bank_account_id' => $bankAccount->id,
        ]);
        $response->assertRedirect('/wallet/withdraw');
        $response->assertSessionHas('error');

        $this->user->wallet->refresh();
        $this->assertEquals(100000, (float) $this->user->wallet->available_balance);
    }

    public function test_cannot_have_two_pending_withdrawals(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        WithdrawalRequest::create([
            'user_id' => $this->user->id,
            'wallet_id' => $this->user->wallet->id,
            'amount' => 5000,
            'fee_percent' => 0,
            'fee_amount' => 0,
            'net_amount' => 5000,
            'bank_account_id' => $bankAccount->id,
            'bank_name' => 'GTBank',
            'account_number' => '0123456789',
            'account_name' => 'Test User',
            'status' => WithdrawalRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->user);
        $response = $this->from('/wallet/withdraw')->post('/wallet/withdraw', [
            'amount' => 5000,
            'bank_account_id' => $bankAccount->id,
        ]);
        $response->assertRedirect('/wallet/withdraw');
        $response->assertSessionHas('error');
    }

    public function test_admin_can_approve_and_mark_paid(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->actingAs($this->user);
        $this->post('/wallet/withdraw', [
            'amount' => 20000,
            'bank_account_id' => $bankAccount->id,
        ]);

        $request = WithdrawalRequest::where('user_id', $this->user->id)->first();

        $this->actingAs($this->admin);
        $response = $this->post("/admin/withdrawal-requests/{$request->id}/approve");
        $response->assertRedirect();

        $request->refresh();
        $this->assertEquals(WithdrawalRequest::STATUS_APPROVED, $request->status);
        $this->assertEquals($this->admin->id, $request->admin_id);

        // Member notified
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->user->id,
            'notifiable_type' => User::class,
        ]);

        $response = $this->post("/admin/withdrawal-requests/{$request->id}/mark-paid");
        $response->assertRedirect();

        $request->refresh();
        $this->assertEquals(WithdrawalRequest::STATUS_PAID, $request->status);
        $this->assertNotNull($request->paid_at);
    }

    public function test_admin_reject_refunds_wallet(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $this->actingAs($this->user);
        $this->post('/wallet/withdraw', [
            'amount' => 20000,
            'bank_account_id' => $bankAccount->id,
        ]);

        $this->user->wallet->refresh();
        $this->assertEquals(80000, (float) $this->user->wallet->available_balance);

        $request = WithdrawalRequest::where('user_id', $this->user->id)->first();

        $this->actingAs($this->admin);
        $response = $this->post("/admin/withdrawal-requests/{$request->id}/reject", [
            'admin_note' => 'Verification failed',
        ]);
        $response->assertRedirect();

        $request->refresh();
        $this->assertEquals(WithdrawalRequest::STATUS_REJECTED, $request->status);
        $this->assertEquals('Verification failed', $request->admin_note);

        // Funds refunded
        $this->user->wallet->refresh();
        $this->assertEquals(100000, (float) $this->user->wallet->available_balance);

        // Refund transaction recorded
        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $this->user->wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'reference' => 'WR-'.$request->id.'-REFUND',
        ]);
    }

    public function test_admin_search_respects_status_filter(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '9998887777',
            'is_default' => true,
        ]);

        $pendingRequest = WithdrawalRequest::create([
            'user_id' => $this->user->id,
            'wallet_id' => $this->user->wallet->id,
            'amount' => 5000,
            'fee_percent' => 0,
            'fee_amount' => 0,
            'net_amount' => 5000,
            'bank_account_id' => $bankAccount->id,
            'bank_name' => 'GTBank',
            'account_number' => '9998887777',
            'account_name' => 'Test User',
            'status' => WithdrawalRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin);

        $this->get('/admin/withdrawal-requests?status=paid&search=9998887777')
            ->assertOk()
            ->assertViewHas('withdrawalRequests', fn ($requests) => ! $requests->contains('id', $pendingRequest->id));
    }

    public function test_non_admin_cannot_review_withdrawals(): void
    {
        $bankAccount = BankAccount::create([
            'user_id' => $this->user->id,
            'bank_name' => 'GTBank',
            'account_name' => 'Test User',
            'account_number' => '0123456789',
            'is_default' => true,
        ]);

        $request = WithdrawalRequest::create([
            'user_id' => $this->user->id,
            'wallet_id' => $this->user->wallet->id,
            'amount' => 5000,
            'fee_percent' => 0,
            'fee_amount' => 0,
            'net_amount' => 5000,
            'bank_account_id' => $bankAccount->id,
            'bank_name' => 'GTBank',
            'account_number' => '0123456789',
            'account_name' => 'Test User',
            'status' => WithdrawalRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->user);
        $response = $this->get('/admin/withdrawal-requests');
        $response->assertForbidden();

        $response = $this->post("/admin/withdrawal-requests/{$request->id}/approve");
        $response->assertForbidden();
    }
}
