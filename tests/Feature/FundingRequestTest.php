<?php

namespace Tests\Feature;

use App\Models\FundingRequest;
use App\Models\PaymentAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FundingRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private PaymentAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        Wallet::create(['user_id' => $this->admin->id]);

        $this->member = User::factory()->create();
        Wallet::create(['user_id' => $this->member->id, 'available_balance' => 0]);

        $this->account = PaymentAccount::create([
            'bank_name' => 'GTBank',
            'account_name' => 'CashFlow Circle Ltd',
            'account_number' => '0123456789',
        ]);
    }

    public function test_member_can_submit_funding_request(): void
    {
        $this->actingAs($this->member);
        $response = $this->post('/wallet/fund', [
            'amount' => 15000,
            'payment_account_id' => $this->account->id,
            'reference' => 'GTB-123456',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('funding_requests', [
            'wallet_id' => $this->member->wallet->id,
            'amount' => 15000,
            'payment_account_id' => $this->account->id,
            'status' => FundingRequest::STATUS_PENDING,
        ]);
    }

    public function test_member_cannot_submit_funding_request_without_account(): void
    {
        $this->actingAs($this->member);
        $response = $this->post('/wallet/fund', [
            'amount' => 15000,
        ]);

        $response->assertSessionHasErrors('payment_account_id');
        $this->assertDatabaseCount('funding_requests', 0);
    }

    public function test_admin_funding_requests_index_loads(): void
    {
        FundingRequest::create([
            'wallet_id' => $this->member->wallet->id,
            'amount' => 15000,
            'payment_account_id' => $this->account->id,
            'status' => FundingRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin);
        $response = $this->get('/admin/funding-requests');
        $response->assertStatus(200);
        $response->assertSee('Funding Requests');
    }

    public function test_admin_can_approve_funding_request(): void
    {
        $fundingRequest = FundingRequest::create([
            'wallet_id' => $this->member->wallet->id,
            'amount' => 20000,
            'payment_account_id' => $this->account->id,
            'status' => FundingRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin);
        $response = $this->post("/admin/funding-requests/{$fundingRequest->id}/approve");

        $response->assertRedirect();

        $this->member->wallet->refresh();
        $this->assertEquals(20000, (float) $this->member->wallet->available_balance);

        $this->assertDatabaseHas('funding_requests', [
            'id' => $fundingRequest->id,
            'status' => FundingRequest::STATUS_APPROVED,
            'admin_id' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $this->member->wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => 20000,
            'reference' => 'FR-'.$fundingRequest->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'type' => 'App\Notifications\FundingApproved',
        ]);
    }

    public function test_admin_can_reject_funding_request_without_crediting(): void
    {
        $fundingRequest = FundingRequest::create([
            'wallet_id' => $this->member->wallet->id,
            'amount' => 20000,
            'payment_account_id' => $this->account->id,
            'status' => FundingRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin);
        $response = $this->post("/admin/funding-requests/{$fundingRequest->id}/reject", [
            'admin_note' => 'Payment not received',
        ]);

        $response->assertRedirect();

        $this->member->wallet->refresh();
        $this->assertEquals(0, (float) $this->member->wallet->available_balance);

        $this->assertDatabaseHas('funding_requests', [
            'id' => $fundingRequest->id,
            'status' => FundingRequest::STATUS_REJECTED,
            'admin_note' => 'Payment not received',
        ]);

        $this->assertDatabaseHas('notifications', [
            'type' => 'App\Notifications\FundingRejected',
        ]);
    }

    public function test_reviewed_funding_request_cannot_be_approved_twice(): void
    {
        $fundingRequest = FundingRequest::create([
            'wallet_id' => $this->member->wallet->id,
            'amount' => 20000,
            'payment_account_id' => $this->account->id,
            'status' => FundingRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($this->admin);
        $response = $this->post("/admin/funding-requests/{$fundingRequest->id}/approve");

        $response->assertSessionHas('error');

        $this->member->wallet->refresh();
        $this->assertEquals(0, (float) $this->member->wallet->available_balance);
    }

    public function test_admin_can_manually_fund_member_wallet(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post("/admin/users/{$this->member->id}/fund", [
            'amount' => 50000,
            'note' => 'Welcome bonus',
        ]);

        $response->assertRedirect();

        $this->member->wallet->refresh();
        $this->assertEquals(50000, (float) $this->member->wallet->available_balance);

        $this->assertDatabaseHas('transactions', [
            'wallet_id' => $this->member->wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => 50000,
            'description' => 'Welcome bonus',
        ]);
    }

    public function test_admin_can_create_payment_account(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post('/admin/payment-accounts', [
            'bank_name' => 'Access Bank',
            'account_name' => 'CashFlow Circle Ltd',
            'account_number' => '0987654321',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('payment_accounts', [
            'bank_name' => 'Access Bank',
            'account_number' => '0987654321',
            'is_active' => 1,
        ]);
    }

    public function test_admin_can_toggle_payment_account(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post("/admin/payment-accounts/{$this->account->id}/toggle");

        $response->assertRedirect();
        $this->assertDatabaseHas('payment_accounts', [
            'id' => $this->account->id,
            'is_active' => 0,
        ]);
    }

    public function test_member_cannot_access_funding_request_admin_routes(): void
    {
        $this->actingAs($this->member);
        $response = $this->get('/admin/funding-requests');
        $response->assertForbidden();
    }
}
