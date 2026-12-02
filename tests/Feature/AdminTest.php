<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        Wallet::create(['user_id' => $this->admin->id]);
    }

    public function test_admin_dashboard_loads(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin');
        $response->assertStatus(200);
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $member = User::factory()->create();
        Wallet::create(['user_id' => $member->id]);

        $this->actingAs($member);
        $response = $this->get('/admin');
        $response->assertForbidden();
    }

    public function test_admin_circles_index(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin/circles');
        $response->assertStatus(200);
    }

    public function test_admin_create_circle_form(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin/circles/create');
        $response->assertStatus(200);
    }

    public function test_admin_users_index(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin/users');
        $response->assertStatus(200);
    }

    public function test_admin_store_circle(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post('/admin/circles', [
            'name' => 'Admin Circle',
            'description' => 'Created by admin',
            'contribution_amount' => 10000,
            'max_members' => 10,
            'cycle_frequency' => 'monthly',
            'penalty_rate' => 10,
            'commission_rate' => 5,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('circles', ['name' => 'Admin Circle', 'commission_rate' => 0.05]);
    }

    public function test_admin_store_circle_without_penalty_and_commission(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post('/admin/circles', [
            'name' => 'No Fee Circle',
            'contribution_amount' => 10000,
            'max_members' => 10,
            'cycle_frequency' => 'monthly',
            'penalty_type' => 'none',
            'commission_type' => 'none',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('circles', [
            'name' => 'No Fee Circle',
            'penalty_type' => 'none',
            'penalty_rate' => 0,
            'commission_type' => 'none',
            'commission_rate' => 0,
        ]);
    }

    public function test_admin_store_circle_with_flat_fees(): void
    {
        $this->actingAs($this->admin);
        $response = $this->post('/admin/circles', [
            'name' => 'Flat Fee Circle',
            'contribution_amount' => 10000,
            'max_members' => 10,
            'cycle_frequency' => 'monthly',
            'penalty_type' => 'flat',
            'penalty_amount' => 500,
            'commission_type' => 'flat',
            'commission_amount' => 1500,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('circles', [
            'name' => 'Flat Fee Circle',
            'penalty_type' => 'flat',
            'penalty_amount' => 500,
            'penalty_rate' => 0,
            'commission_type' => 'flat',
            'commission_amount' => 1500,
            'commission_rate' => 0,
        ]);
    }

    public function test_admin_edit_circle_form(): void
    {
        $circle = Circle::factory()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->admin);
        $response = $this->get("/admin/circles/{$circle->id}/edit");
        $response->assertStatus(200);
        $response->assertSee($circle->name);
    }

    public function test_admin_update_circle(): void
    {
        $circle = Circle::factory()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->admin);
        $response = $this->put("/admin/circles/{$circle->id}", [
            'name' => 'Updated Circle Name',
            'description' => 'Updated description',
            'contribution_amount' => 15000,
            'max_members' => 8,
            'cycle_frequency' => 'weekly',
            'penalty_rate' => 15,
            'commission_rate' => 3,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('circles', [
            'id' => $circle->id,
            'name' => 'Updated Circle Name',
            'penalty_rate' => 0.15,
            'commission_rate' => 0.03,
        ]);
    }

    public function test_admin_update_circle_to_flat_and_none_fees(): void
    {
        $circle = Circle::factory()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->admin);
        $response = $this->put("/admin/circles/{$circle->id}", [
            'name' => 'Mixed Fee Circle',
            'contribution_amount' => 15000,
            'max_members' => 8,
            'cycle_frequency' => 'weekly',
            'penalty_type' => 'flat',
            'penalty_amount' => 800,
            'commission_type' => 'none',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('circles', [
            'id' => $circle->id,
            'name' => 'Mixed Fee Circle',
            'penalty_type' => 'flat',
            'penalty_amount' => 800,
            'penalty_rate' => 0,
            'commission_type' => 'none',
            'commission_rate' => 0,
            'commission_amount' => 0,
        ]);
    }

    public function test_admin_import_form(): void
    {
        $circle = Circle::factory()->create(['created_by' => $this->admin->id]);

        $this->actingAs($this->admin);
        $response = $this->get("/admin/circles/{$circle->id}/import");
        $response->assertStatus(200);
    }

    public function test_admin_import_members_csv(): void
    {
        $circle = Circle::factory()->create(['created_by' => $this->admin->id]);
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $csvContent = "user_id,slots_count\n{$user1->id},1\n{$user2->id},2\n";
        $csvFile = tmpfile();
        fwrite($csvFile, $csvContent);
        $csvPath = stream_get_meta_data($csvFile)['uri'];

        $this->actingAs($this->admin);
        $response = $this->post("/admin/circles/{$circle->id}/import", [
            'csv_file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('members.csv', file_get_contents($csvPath)),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('circle_members', ['circle_id' => $circle->id, 'user_id' => $user1->id]);
        $this->assertDatabaseHas('circle_members', ['circle_id' => $circle->id, 'user_id' => $user2->id]);
    }

    public function test_admin_activities_log(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin/activities');
        $response->assertStatus(200);
    }

    public function test_admin_settings_page_loads(): void
    {
        $this->actingAs($this->admin);
        $response = $this->get('/admin/settings');
        $response->assertStatus(200);
        $response->assertSee('Kuda API Settings');
    }

    public function test_admin_update_settings(): void
    {
        $this->actingAs($this->admin);
        $response = $this->put('/admin/settings', [
            'kuda_api_url' => 'https://kuda-openapi.kuda.com/v2.1',
            'kuda_email' => 'test@kuda.com',
            'kuda_api_key' => 'test-api-key-12345678',
            'kuda_webhook_username' => 'webhook_user',
            'kuda_webhook_password' => 'webhook_pass',
            'kuda_webhook_secret' => 'webhook-secret-12345678',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('settings', ['key' => 'kuda_email', 'value' => 'test@kuda.com']);
        $this->assertDatabaseHas('settings', ['key' => 'kuda_api_key', 'value' => 'test-api-key-12345678']);
    }

    public function test_admin_test_connection_without_keys(): void
    {
        $this->actingAs($this->admin);
        $response = $this->postJson('/admin/settings/test');
        $response->assertJson(['success' => false]);
    }
}
