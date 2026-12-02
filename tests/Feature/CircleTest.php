<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\Ledger;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CircleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private CircleService $circleService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Wallet::create(['user_id' => $this->user->id, 'available_balance' => 100000]);
        $this->circleService = new CircleService();
    }

    public function test_circle_index_loads(): void
    {
        $this->actingAs($this->user);
        $response = $this->get('/circles');
        $response->assertStatus(200);
    }

    public function test_my_circles_loads(): void
    {
        $this->actingAs($this->user);
        $response = $this->get('/my-circles');
        $response->assertStatus(200);
    }

    public function test_circle_show_page(): void
    {
        $circle = $this->createCircleWithMember();

        $this->actingAs($this->user);
        $response = $this->get("/circles/{$circle->id}");
        $response->assertStatus(200);
    }

    public function test_circle_rules_page_loads(): void
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $circle = $this->circleService->createCircle([
            'name' => 'Rules Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
            'penalty_rate' => 10,
            'commission_rate' => 5,
        ], $creator);

        $this->actingAs($this->user);
        $response = $this->get("/circles/{$circle->id}/rules");
        $response->assertStatus(200);
        $response->assertSee('Rules');
        $response->assertSee('5.0%');
    }

    public function test_join_circle(): void
    {
        $other = User::factory()->create();
        Wallet::create(['user_id' => $other->id, 'available_balance' => 50000]);

        $circle = $this->circleService->createCircle([
            'name' => 'Join Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $other);

        $this->actingAs($this->user);
        $response = $this->post("/circles/{$circle->id}/join");
        $response->assertRedirect();

        $this->assertDatabaseHas('circle_members', [
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_pay_contribution(): void
    {
        $circle = $this->createCircleWithMember(true);

        $this->actingAs($this->user);
        $response = $this->post("/circles/{$circle->id}/pay");
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('ledgers', [
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
            'type' => Ledger::TYPE_CONTRIBUTION,
        ]);
    }

    public function test_pay_insufficient_funds(): void
    {
        $this->user->wallet->update(['available_balance' => 0]);
        $circle = $this->createCircleWithMember(true);

        $this->actingAs($this->user);
        $response = $this->post("/circles/{$circle->id}/pay");
        $response->assertSessionHas('error');
    }

    public function test_leave_circle(): void
    {
        $circle = $this->createCircleWithMember(true);

        $secondMember = $circle->members()->where('user_id', '!=', $this->user->id)->first();
        $circle->update(['current_payout_member_id' => $secondMember->user_id]);

        $this->actingAs($this->user);
        $response = $this->post("/circles/{$circle->id}/leave");
        $response->assertRedirect(route('circles.my'));

        $this->assertDatabaseHas('circle_members', [
            'circle_id' => $circle->id,
            'user_id' => $this->user->id,
            'status' => CircleMember::STATUS_INACTIVE,
        ]);
    }

    public function test_contributions_page_loads(): void
    {
        $circle = $this->createCircleWithMember(true);

        $this->actingAs($this->user);
        $response = $this->get("/circles/{$circle->id}/contributions");
        $response->assertStatus(200);
    }

    public function test_calendar_page_loads(): void
    {
        $circle = $this->createCircleWithMember(true);

        $this->actingAs($this->user);
        $response = $this->get("/circles/{$circle->id}/calendar");
        $response->assertStatus(200);
    }

    private function createCircleWithMember(bool $activate = false): Circle
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id, 'available_balance' => 50000]);

        $circle = $this->circleService->createCircle([
            'name' => 'Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->circleService->joinCircle($circle, $this->user);

        if ($activate) {
            $secondMember = User::factory()->create();
            Wallet::create(['user_id' => $secondMember->id, 'available_balance' => 50000]);
            $this->circleService->joinCircle($circle, $secondMember);
            $this->circleService->activateCircle($circle->fresh());
        }

        return $circle->fresh();
    }
}
