<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_admin_is_available_only_at_the_new_path(): void
    {
        $this->get('/deployed12292026')->assertOk();
        $this->get('/admin')->assertNotFound();
    }
}
