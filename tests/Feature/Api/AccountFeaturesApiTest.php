<?php

namespace Tests\Feature\Api;

use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccountFeaturesApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Wallet::create(['user_id' => $this->user->id]);
        $this->token = $this->user->createToken('test', ['member'], now()->addDay())->plainTextToken;
    }

    private function api()
    {
        return $this->withToken($this->token);
    }

    private function makeNotification(string $type = 'payment_reminder', ?string $readAt = null): string
    {
        $id = (string) Str::uuid();

        $this->user->notifications()->create([
            'id' => $id,
            'type' => 'App\\Notifications\\PaymentReminder',
            'data' => ['type' => $type, 'title' => 'Reminder', 'message' => 'Pay up'],
            'read_at' => $readAt,
        ]);

        return $id;
    }

    public function test_notifications_list_unread_and_mark_read(): void
    {
        $unread = $this->makeNotification();
        $this->makeNotification('payout_ready', now()->toDateTimeString());

        $this->api()->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->api()->getJson('/api/v1/notifications/unread')
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('alert.id', $unread);

        $this->api()->postJson('/api/v1/notifications/'.$unread.'/read')->assertOk();
        $this->assertNotNull($this->user->fresh()->notifications()->find($unread)->read_at);
        $this->api()->getJson('/api/v1/notifications/unread')->assertJsonPath('count', 0);

        $this->api()->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->assertSame(0, $this->user->unreadNotifications()->count());
    }

    public function test_marking_another_users_notification_returns_404(): void
    {
        $other = User::factory()->create();
        $id = (string) Str::uuid();
        $other->notifications()->create([
            'id' => $id,
            'type' => 'App\\Notifications\\PaymentReminder',
            'data' => ['type' => 'payment_reminder'],
        ]);

        $this->api()->postJson('/api/v1/notifications/'.$id.'/read')->assertNotFound();
    }

    public function test_notification_preferences_merge_partial_updates(): void
    {
        $this->user->update([
            'notification_preferences' => ['payment_reminder' => true, 'payout_ready' => true],
        ]);

        $this->api()->putJson('/api/v1/notifications/preferences', [
            'payment_reminder' => false,
        ])->assertOk()->assertJsonPath('preferences.payment_reminder', false);

        $preferences = $this->user->refresh()->notification_preferences;
        $this->assertFalse($preferences['payment_reminder']);
        $this->assertTrue($preferences['payout_ready']);

        $this->api()->putJson('/api/v1/notifications/preferences', [
            'preferences' => ['penalty_applied' => false],
        ])->assertOk();

        $this->assertFalse($this->user->refresh()->notification_preferences['penalty_applied']);
        $this->assertFalse($this->user->refresh()->notification_preferences['payment_reminder']);
    }

    public function test_faqs_are_parsed_from_settings(): void
    {
        Setting::set('faq_items', "How do I join?|Tap join on any open circle.\nWhen do I get paid?|On your payout date.");

        $response = $this->api()->getJson('/api/v1/support/faqs')->assertOk();

        $this->assertCount(2, $response->json('faqs'));
        $this->assertSame('How do I join?', $response->json('faqs.0.question'));
        $this->assertSame('On your payout date.', $response->json('faqs.1.answer'));
    }

    public function test_support_ticket_creation_and_ownership(): void
    {
        $response = $this->api()->postJson('/api/v1/support/tickets', [
            'name' => 'Api User',
            'subject' => 'Help me',
            'message' => 'I need assistance.',
        ])->assertCreated();

        $ticketId = $response->json('ticket.id');

        $this->assertDatabaseHas('support_tickets', [
            'user_id' => $this->user->id,
            'subject' => 'Help me',
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $this->api()->getJson('/api/v1/support/tickets/'.$ticketId)->assertOk();
        $this->api()->getJson('/api/v1/support/tickets')->assertOk()->assertJsonCount(1, 'data');

        $other = User::factory()->create();
        $otherToken = $other->createToken('test', ['member'], now()->addDay())->plainTextToken;

        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)->getJson('/api/v1/support/tickets/'.$ticketId)->assertForbidden();
    }

    public function test_two_factor_setup_confirm_and_disable(): void
    {
        $setup = $this->api()->getJson('/api/v1/profile/2fa')->assertOk();
        $secret = $setup->json('secret');
        $this->assertNotEmpty($secret);

        $google2fa = new Google2FA;
        $code = $google2fa->getCurrentOtp($secret);

        $confirm = $this->api()->postJson('/api/v1/profile/2fa/confirm', ['code' => $code])
            ->assertOk();

        $recoveryCodes = $confirm->json('recovery_codes');
        $this->assertCount(8, $recoveryCodes);
        $this->assertTrue($this->user->refresh()->hasTwoFactorConfirmed());

        $storedCodes = json_decode((string) $this->user->two_factor_recovery_codes, true);
        $this->assertCount(8, $storedCodes);
        foreach ($recoveryCodes as $index => $recoveryCode) {
            $this->assertNotSame($recoveryCode, $storedCodes[$index]);
            $this->assertTrue(Hash::check($recoveryCode, $storedCodes[$index]));
        }

        $this->api()->getJson('/api/v1/profile/2fa/recovery-codes')
            ->assertOk()
            ->assertJsonPath('recovery_codes_count', 8)
            ->assertJsonMissingPath('recovery_codes');

        $this->assertTrue($this->user->consumeRecoveryCode($recoveryCodes[0]));
        $this->assertFalse($this->user->consumeRecoveryCode($recoveryCodes[0]));
        $this->assertCount(7, json_decode((string) $this->user->refresh()->two_factor_recovery_codes, true));

        $this->api()->postJson('/api/v1/profile/2fa/disable', ['password' => 'wrong'])
            ->assertStatus(422);

        $this->api()->postJson('/api/v1/profile/2fa/disable', ['password' => 'password'])
            ->assertOk();

        $this->assertFalse($this->user->refresh()->hasTwoFactorEnabled());
    }

    public function test_dashboard_returns_stats_and_checklist(): void
    {
        $this->api()->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'user',
                'stats' => ['active_circles', 'total_contributed', 'unread_notifications'],
                'circles',
                'recent_contributions',
                'recent_payouts',
                'checklist' => ['items', 'completed', 'total', 'all_done'],
            ]);
    }

    public function test_password_hash_is_never_exposed(): void
    {
        $response = $this->api()->getJson('/api/v1/auth/me')->assertOk();

        $this->assertArrayNotHasKey('password', $response->json('data'));
        $this->assertArrayNotHasKey('two_factor_secret', $response->json('data'));
        $this->assertTrue(Hash::check('password', $this->user->password));
    }
}
