<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\PaymentDueReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unread_endpoint_requires_auth(): void
    {
        $this->getJson('/notifications/unread')->assertUnauthorized();
    }

    public function test_unread_endpoint_returns_count_and_alert(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);

        $circle = Circle::factory()->create();
        $user->notify(new PaymentDueReminder($circle, 10000.0, 'Aug 20, 2026'));

        $response = $this->actingAs($user)->getJson('/notifications/unread');

        $response->assertOk();
        $response->assertJsonPath('count', 1);
        $response->assertJsonStructure(['count', 'alert' => ['id', 'message']]);
    }

    public function test_unread_endpoint_returns_null_alert_when_all_read(): void
    {
        $user = User::factory()->create();
        Wallet::create(['user_id' => $user->id]);

        $circle = Circle::factory()->create();
        $user->notify(new PaymentDueReminder($circle, 10000.0, 'Aug 20, 2026'));
        $user->unreadNotifications->markAsRead();

        $this->actingAs($user->fresh())->getJson('/notifications/unread')
            ->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('alert', null);
    }
}
