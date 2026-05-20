<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_health_endpoint_responds(): void
    {
        $response = $this->getJson('/api/v1/health');
        $response->assertStatus(200);
    }
}
