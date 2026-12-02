<?php

namespace Tests\Unit;

use App\Models\Circle;
use App\Models\CircleMember;
use App\Models\CirclePayout;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CircleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircleServiceTest extends TestCase
{
    use RefreshDatabase;

    private CircleService $circleService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->circleService = new CircleService();
    }

    public function test_create_circle_creates_circle_without_auto_joining_creator(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);

        $circle = $this->circleService->createCircle([
            'name' => 'Test Circle',
            'description' => 'A test circle',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $user);

        $this->assertDatabaseHas('circles', [
            'name' => 'Test Circle',
            'status' => Circle::STATUS_PENDING,
            'created_by' => $user->id,
        ]);

        $circle->refresh();
        $this->assertEquals(5, $circle->getSlotsRemaining(), 'All 5 slots should be available for admin to fill');

        $this->assertDatabaseCount('circle_members', 0);
    }

    public function test_create_circle_auto_computes_end_date_from_start_date(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);

        $circle = $this->circleService->createCircle([
            'name' => 'Dated Circle',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
            'start_date' => '2026-01-01',
        ], $user);

        $circle->refresh();
        $this->assertNotNull($circle->end_date);
        $this->assertEquals('2026-06-01', $circle->end_date->format('Y-m-d'));
    }

    public function test_create_circle_end_date_honors_payout_every_n_cycles(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);

        $circle = $this->circleService->createCircle([
            'name' => 'Accumulated Circle',
            'contribution_amount' => 5000,
            'max_members' => 3,
            'cycle_frequency' => 'weekly',
            'start_date' => '2026-01-05',
            'payout_every_n_cycles' => 4,
        ], $user);

        $circle->refresh();
        $this->assertNotNull($circle->end_date);
        $this->assertEquals('2026-03-30', $circle->end_date->format('Y-m-d'));
    }

    public function test_join_circle_adds_member(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $circle = $this->circleService->createCircle([
            'name' => 'Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->circleService->joinCircle($circle, $member);

        $this->assertDatabaseHas('circle_members', [
            'circle_id' => $circle->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_join_circle_throws_when_slots_full(): void
    {
        $creator = User::factory()->create();
        $circle = $this->circleService->createCircle([
            'name' => 'Slot Test',
            'contribution_amount' => 5000,
            'max_members' => 6,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->assertEquals(6, $circle->getSlotsRemaining());

        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $member3 = User::factory()->create();
        $this->circleService->joinCircle($circle, $member1);
        $this->circleService->joinCircle($circle, $member2);
        $this->circleService->joinCircle($circle, $member3);

        $this->assertEquals(3, $circle->getSlotsRemaining());

        // Admin can now fill ALL remaining slots (no 50/50 split)
        $adminAdded = User::factory()->create();
        $this->circleService->addMember($circle, $adminAdded, 1, CircleMember::GROUP_ADMIN);
        $adminAdded2 = User::factory()->create();
        $this->circleService->addMember($circle, $adminAdded2, 2, CircleMember::GROUP_ADMIN);

        $this->assertTrue($circle->isFull());

        $overflow = User::factory()->create();
        try {
            $this->circleService->joinCircle($circle, $overflow);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('already full', $e->getMessage());
        }
    }

    public function test_join_circle_throws_when_already_member(): void
    {
        $creator = User::factory()->create();
        $member = User::factory()->create();
        $circle = $this->circleService->createCircle([
            'name' => 'Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->circleService->joinCircle($circle, $member);

        try {
            $this->circleService->joinCircle($circle, $member);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('already a member', $e->getMessage());
        }
    }

    public function test_activate_circle_requires_1_member(): void
    {
        $creator = User::factory()->create();
        $circle = $this->circleService->createCircle([
            'name' => 'Empty',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        try {
            $this->circleService->activateCircle($circle);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('at least 1 member', $e->getMessage());
        }
    }

    public function test_activate_circle_sets_active_and_assigns_payout(): void
    {
        $creator = User::factory()->create();
        $circle = $this->circleService->createCircle([
            'name' => 'Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $member1 = User::factory()->create();
        $member2 = User::factory()->create();
        $this->circleService->joinCircle($circle, $member1);
        $this->circleService->joinCircle($circle, $member2);
        $this->circleService->activateCircle($circle->fresh());

        $circle->refresh();
        $this->assertEquals(Circle::STATUS_ACTIVE, $circle->status);
        $this->assertEquals(1, $circle->current_cycle);
        $this->assertNotNull($circle->current_payout_member_id);
    }

    public function test_advance_cycle_increments_cycle(): void
    {
        $creator = User::factory()->create();
        $m1 = User::factory()->create();
        $m2 = User::factory()->create();

        $circle = $this->circleService->createCircle([
            'name' => 'Advance Test',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->circleService->joinCircle($circle, $m1);
        $this->circleService->joinCircle($circle, $m2);
        $this->circleService->activateCircle($circle->fresh());

        $this->circleService->advanceCycle($circle->fresh());

        $this->assertEquals(2, $circle->fresh()->current_cycle);
    }

    public function test_advance_cycle_completes_when_all_members_paid(): void
    {
        $creator = User::factory()->create();
        $m1 = User::factory()->create();
        $m2 = User::factory()->create();

        $circle = $this->circleService->createCircle([
            'name' => 'Done',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->circleService->joinCircle($circle, $m1);
        $this->circleService->joinCircle($circle, $m2);
        $this->circleService->activateCircle($circle->fresh());

        $this->circleService->advanceCycle($circle->fresh());
        $this->assertEquals(2, $circle->fresh()->current_cycle);

        $this->circleService->advanceCycle($circle->fresh());
        $this->assertEquals(Circle::STATUS_COMPLETED, $circle->fresh()->status);
    }

    public function test_pause_and_resume_circle(): void
    {
        $creator = User::factory()->create();
        $circle = $this->circleService->createCircle([
            'name' => 'Pause',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $m1 = User::factory()->create();
        $m2 = User::factory()->create();
        $this->circleService->joinCircle($circle, $m1);
        $this->circleService->joinCircle($circle, $m2);
        $this->circleService->activateCircle($circle->fresh());

        $this->circleService->pauseCircle($circle->fresh());
        $this->assertEquals(Circle::STATUS_PAUSED, $circle->fresh()->status);

        $this->circleService->resumeCircle($circle->fresh());
        $this->assertEquals(Circle::STATUS_ACTIVE, $circle->fresh()->status);
    }

    public function test_get_available_circles_excludes_joined_and_full(): void
    {
        $user = User::factory()->create();
        $creator = User::factory()->create();

        $circle1 = $this->circleService->createCircle([
            'name' => 'My Circle',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $circle2 = $this->circleService->createCircle([
            'name' => 'Other Circle',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $this->circleService->joinCircle($circle1, $user);

        $available = $this->circleService->getAvailableCircles($user);

        $this->assertNotContains($circle1->id, $available->pluck('id'));
        $this->assertContains($circle2->id, $available->pluck('id'));
    }

    public function test_get_my_circles_returns_only_joined(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $circle = $this->circleService->createCircle([
            'name' => 'Joined',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $user);

        $this->circleService->joinCircle($circle, $user);

        $otherCircle = $this->circleService->createCircle([
            'name' => 'Not Joined',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $other);

        $myCircles = $this->circleService->getMyCircles($user);

        $this->assertContains($circle->id, $myCircles->pluck('id'));
        $this->assertNotContains($otherCircle->id, $myCircles->pluck('id'));
    }

    private function makeCircleWithMembers(int $maxMembers, int $memberCount): Circle
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id]);

        $circle = $this->circleService->createCircle([
            'name' => 'Position Test',
            'contribution_amount' => 5000,
            'max_members' => $maxMembers,
            'cycle_frequency' => 'monthly',
        ], $creator);

        for ($i = 0; $i < $memberCount; $i++) {
            $user = User::factory()->create();
            Wallet::create(['user_id' => $user->id]);
            $this->circleService->joinCircle($circle, $user);
        }

        return $circle;
    }

    public function test_assign_position_moves_member_to_empty_position(): void
    {
        $circle = $this->makeCircleWithMembers(5, 2);

        // Reverse order: first joiner has position 5, second has 4
        $members = $circle->activeMembers()->orderBy('payout_order')->get();
        $target = $members->last(); // position 4

        $this->circleService->assignPayoutPosition($circle, $target, 1);

        $this->assertEquals(1, $target->fresh()->payout_order);
    }

    public function test_assign_position_swaps_two_members(): void
    {
        $circle = $this->makeCircleWithMembers(5, 3);

        // Positions: joiner1=5, joiner2=4, joiner3=3
        $positionFive = $circle->activeMembers()->where('payout_order', 5)->first();
        $positionThree = $circle->activeMembers()->where('payout_order', 3)->first();

        $this->circleService->assignPayoutPosition($circle, $positionFive, 3);

        $this->assertEquals(3, $positionFive->fresh()->payout_order);
        $this->assertEquals(5, $positionThree->fresh()->payout_order);
    }

    public function test_assign_position_rejects_out_of_range(): void
    {
        $circle = $this->makeCircleWithMembers(5, 2);
        $member = $circle->activeMembers()->first();

        try {
            $this->circleService->assignPayoutPosition($circle, $member, 6);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('between 1 and', $e->getMessage());
        }
    }

    public function test_assign_position_blocked_after_payout_on_active_circle(): void
    {
        $circle = $this->makeCircleWithMembers(5, 3);
        $this->circleService->activateCircle($circle);

        // Pick a member who is NOT the current payout recipient
        $collector = $circle->activeMembers()
            ->where('user_id', '!=', $circle->current_payout_member_id)
            ->orderBy('payout_order')
            ->first();

        CirclePayout::create([
            'circle_id' => $circle->id,
            'user_id' => $collector->user_id,
            'cycle_number' => 1,
            'amount' => 15000,
            'status' => CirclePayout::STATUS_COMPLETED,
        ]);

        try {
            $this->circleService->assignPayoutPosition($circle, $collector, 5);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('already collected', $e->getMessage());
        }
    }

    public function test_assign_position_blocked_for_current_payout_member(): void
    {
        $circle = $this->makeCircleWithMembers(5, 3);
        $this->circleService->activateCircle($circle);

        $currentMember = $circle->activeMembers()
            ->where('user_id', $circle->current_payout_member_id)
            ->first();

        try {
            $this->circleService->assignPayoutPosition($circle, $currentMember, 5);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('current payout member', $e->getMessage());
        }
    }

    public function test_pending_circle_allows_free_position_changes(): void
    {
        $circle = $this->makeCircleWithMembers(5, 3);

        // Pending circle: current payout member not set yet, free to move anyone
        $member = $circle->activeMembers()->where('payout_order', 5)->first();
        $this->circleService->assignPayoutPosition($circle, $member, 1);

        $this->assertEquals(1, $member->fresh()->payout_order);
    }

    public function test_add_member_with_explicit_position(): void
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id]);

        $circle = $this->circleService->createCircle([
            'name' => 'Explicit Position',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $joiner = User::factory()->create();
        Wallet::create(['user_id' => $joiner->id]);
        $this->circleService->joinCircle($circle, $joiner); // gets position 5

        $adminUser = User::factory()->create();
        Wallet::create(['user_id' => $adminUser->id]);
        $member = $this->circleService->addMember($circle, $adminUser, 1, CircleMember::GROUP_ADMIN, 1);

        $this->assertEquals(1, $member->payout_order);
    }

    public function test_add_member_with_taken_position_throws(): void
    {
        $creator = User::factory()->create();
        Wallet::create(['user_id' => $creator->id]);

        $circle = $this->circleService->createCircle([
            'name' => 'Taken Position',
            'contribution_amount' => 5000,
            'max_members' => 5,
            'cycle_frequency' => 'monthly',
        ], $creator);

        $joiner = User::factory()->create();
        Wallet::create(['user_id' => $joiner->id]);
        $this->circleService->joinCircle($circle, $joiner); // position 5

        $adminUser = User::factory()->create();
        Wallet::create(['user_id' => $adminUser->id]);

        try {
            $this->circleService->addMember($circle, $adminUser, 1, CircleMember::GROUP_ADMIN, 5);
            $this->fail('Expected exception was not thrown.');
        } catch (\Exception $e) {
            $this->assertStringContainsString('already taken', $e->getMessage());
        }
    }
}
