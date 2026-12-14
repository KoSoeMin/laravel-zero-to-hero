<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MiddlewareDemoTest extends TestCase
{
    public function test_middleware_demo_route_is_registered(): void
    {
        $this->assertTrue(Route::has('middleware-demo'));
    }

    public function test_middleware_demo_route_responds_successfully(): void
    {
        $response = $this->get(route('middleware-demo'));

        $response->assertOk();
        $response->assertViewIs('middleware-demo');
        $response->assertSee('Middleware Demo');
    }

    public function test_middleware_demo_route_adds_custom_response_header(): void
    {
        $response = $this->get(route('middleware-demo'));

        $response->assertHeader('X-Demo-Middleware', 'active');
    }
}
