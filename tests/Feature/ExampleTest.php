<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_forwarded_https_is_used_for_vite_asset_urls(): void
    {
        $this->get('/', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('https://localhost/build/assets/', false)
            ->assertDontSee('http://localhost/build/assets/', false);
    }
}
