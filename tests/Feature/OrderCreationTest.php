<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function testOrderCreationDecrementsStockAndCalculatesTotal(): void
    {
        $customer = Customer::factory()->create();
        $category = Category::create(['name' => 'engine']);
        $product = Product::factory()->create([
            'price' => 120.50,
            'stock_quantity' => 5,
            'category_id' => $category->id,
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertCreated();
        $response->assertJsonPath('data.total_amount', '241.00');

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'total_amount' => 241.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 120.50,
            'total_price' => 241.00,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 3,
        ]);
    }
}
