<?php

namespace Tests\Feature;

use App\Http\Controllers\TourController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tour_overview_loads_for_guests(): void
    {
        $response = $this->get(route('tour.index'));

        $response->assertOk();
        $response->assertSee('Take the App Tour');
    }

    public function test_all_tour_steps_load_for_guests(): void
    {
        foreach (TourController::STEPS as $i => $step) {
            $this->get(route('tour.show', $step['slug']))
                ->assertOk()
                ->assertSee($step['title']);
        }
    }

    public function test_unknown_tour_step_404s(): void
    {
        $this->get(route('tour.show', 'not-a-real-step'))->assertNotFound();
    }

    public function test_static_pages_load_for_guests(): void
    {
        $pages = [
            'about' => 'About CashFlow Circle',
            'contact' => 'Contact Us',
            'pricing' => 'Pricing',
            'privacy' => 'Privacy Policy',
            'terms' => 'Terms of Service',
        ];

        foreach ($pages as $route => $text) {
            $this->get(route($route))->assertOk()->assertSee($text);
        }
    }

    public function test_home_links_footer_routes_and_tour(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee(route('tour.index'));
        $response->assertSee(route('about'));
        $response->assertSee(route('pricing'));
        $response->assertSee(route('privacy'));
        $response->assertSee(route('terms'));
    }
}
