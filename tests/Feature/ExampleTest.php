<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_public_api_returns_its_service_information(): void
    {
        $response = $this->getJson('/api');

        $response->assertOk()
            ->assertJsonPath('name', 'ShopPro API');
    }
}
