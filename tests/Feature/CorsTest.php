<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_site_origin_receives_credentialed_cors_headers(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost:8080'])
            ->getJson('/api/v1/settings')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8080')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_preflight_allows_the_csrf_header(): void
    {
        $response = $this->withHeaders([
            'Origin' => 'http://localhost:8080',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'x-xsrf-token,content-type',
        ])->options('/api/v1/auth/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8080')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');

        $this->assertStringContainsStringIgnoringCase('x-xsrf-token', (string) $response->headers->get('Access-Control-Allow-Headers'));
    }

    public function test_other_origins_are_not_allowed(): void
    {
        foreach (['https://evil.example.com', 'http://localhost:3000', 'http://localhost:5173', 'https://localhost:8080'] as $origin) {
            $response = $this->withHeaders(['Origin' => $origin])->getJson('/api/v1/settings');

            $this->assertNotEquals($origin, $response->headers->get('Access-Control-Allow-Origin'));
        }
    }

    public function test_web_pages_do_not_send_cors_headers(): void
    {
        $this->withHeaders(['Origin' => 'http://localhost:8080'])
            ->get('/up')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
