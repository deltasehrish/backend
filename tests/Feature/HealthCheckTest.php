<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The keep-alive workflow treats anything other than a 200 from /health as
 * the site being down, so the route has to stay public and cheap.
 */
class HealthCheckTest extends TestCase
{
    public function test_health_endpoint_reports_ok_without_signing_in(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['status', 'message', 'timestamp']);
    }

    public function test_health_endpoint_does_not_start_a_session(): void
    {
        $this->get('/health')->assertCookieMissing(config('session.cookie'));
    }
}
