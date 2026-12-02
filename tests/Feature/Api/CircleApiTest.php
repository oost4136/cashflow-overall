<?php

namespace Tests\Feature\Api;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircleApiTest extends TestCase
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

    public function test_available_circles_exclude_joined_ones(): void
    {
        $available = Circle::factory()->create();
        $joined = Circle::factory()->create();
        CircleMember::factory()->create([
            'circle_id' => $joined->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->api()->getJson('/api/v1/circles')->assertOk();

        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($available->id));
        $this->assertFalse($ids->contains($joined->id));
    }

    public function test_mine_lists_memberships_with_payment_state(): void
    {
        $circle = Circle::factory()->active()->create();
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);

        $this->api()->getJson('/api/v1/circles/mine')
            ->assertOk()
            ->assertJsonPath('data.0.id', $circle->id)
            ->assertJsonPath('data.0.has_paid_this_cycle', false)
            ->assertJsonPath('data.0.my_membership.user_id', $this->user->id);
    }

    public function test_member_can_join_an_open_circle(): void
    {
        $circle = Circle::factory()->create();

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/join', ['slots_count' => 2])
            ->assertCreated()
            ->assertJsonPath('membership.slots_count', 2);

        $this->assertDatabaseHas('circle_members', [
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
            'slots_count' => 2,
            'status' => 'active',
        ]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/join')
            ->assertStatus(422);
    }

    public function test_join_rejects_more_slots_than_remaining(): void
    {
        $circle = Circle::factory()->create(['max_members' => 2]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/join', ['slots_count' => 3])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['circle']);
    }

    public function test_member_can_pay_contribution_from_wallet(): void
    {
        $circle = Circle::factory()->active()->create(['contribution_amount' => 5000]);
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
            'slots_count' => 1,
        ]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/pay')
            ->assertCreated()
            ->assertJsonPath('contribution.type', 'contribution')
            ->assertJsonPath('contribution.amount', 5000);

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
            'type' => 'contribution',
            'cycle_number' => $circle->current_cycle,
            'amount' => 5000,
        ]);

        $this->assertEquals(45000, (float) $this->user->wallet->refresh()->available_balance);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/pay')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['circle']);
    }

    public function test_payment_fails_with_insufficient_wallet_balance(): void
    {
        $this->user->wallet->update(['available_balance' => 100]);
        $circle = Circle::factory()->active()->create(['contribution_amount' => 5000]);
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/pay')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['wallet']);
    }

    public function test_bank_payment_source_requests_wallet_funding(): void
    {
        $circle = Circle::factory()->active()->create(['contribution_amount' => 5000]);
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/pay', ['source' => 'bank'])
            ->assertOk()
            ->assertJsonPath('fund_wallet_required', true)
            ->assertJsonPath('required_amount', 5000);
    }

    public function test_show_rules_calendar_and_contributions(): void
    {
        $circle = Circle::factory()->active()->create();
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);

        $this->api()->getJson('/api/v1/circles/'.$circle->id)
            ->assertOk()
            ->assertJsonStructure(['circle' => ['id', 'slots_remaining'], 'members', 'my_total_contributed']);

        $this->api()->getJson('/api/v1/circles/'.$circle->id.'/rules')
            ->assertOk()
            ->assertJsonStructure(['next_order', 'slots_remaining', 'rules' => ['penalty', 'commission']]);

        $this->api()->getJson('/api/v1/circles/'.$circle->id.'/calendar')
            ->assertOk()
            ->assertJsonStructure(['calendar']);

        $this->api()->getJson('/api/v1/circles/'.$circle->id.'/contributions')
            ->assertOk()
            ->assertJsonStructure(['contributions', 'summary']);
    }

    public function test_contributions_and_upcoming_endpoints(): void
    {
        $circle = Circle::factory()->active()->create();
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);

        $this->api()->getJson('/api/v1/contributions')
            ->assertOk()
            ->assertJsonStructure(['summary', 'contributions', 'payouts']);

        $this->api()->getJson('/api/v1/contributions/upcoming')
            ->assertOk()
            ->assertJsonCount(1, 'upcoming');
    }

    public function test_member_can_leave_circle(): void
    {
        $circle = Circle::factory()->create();
        CircleMember::factory()->create([
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/leave')->assertOk();

        $this->assertDatabaseHas('circle_members', [
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
            'status' => 'inactive',
        ]);

        $this->api()->postJson('/api/v1/circles/'.$circle->id.'/leave')->assertStatus(422);
    }
}
