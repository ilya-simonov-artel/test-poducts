<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderShowNotFoundTest extends TestCase
{
    use RefreshDatabase;

    public function testOrderShowReturnsNotFound(): void
    {
        $response = $this->getJson('/api/v1/orders/999999');

        $response->assertNotFound();
        $response->assertJsonStructure(['message']);
    }
}
