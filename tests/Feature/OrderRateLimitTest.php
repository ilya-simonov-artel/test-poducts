<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function testOrderCreationIsRateLimited(): void
    {
        $customer = Customer::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1000,
            'price' => 1.00,
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/orders', $payload)->assertCreated();
        }

        $this->postJson('/api/v1/orders', $payload)->assertStatus(429);
    }
}

