<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderValidationTest extends TestCase
{
    use RefreshDatabase;

    public function testOrderCreationRejectsInsufficientStock(): void
    {
        $customer = Customer::factory()->create();
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 1,
            'price' => 10.00,
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
    }

    public function testOrderCreationRejectsInvalidItemsFormat(): void
    {
        $customer = Customer::factory()->create();

        $payload = [
            'customer_id' => $customer->id,
            'items' => 'not-an-array',
        ];

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
        $response->assertJsonPath('errors.items.0', 'The items field must be an array.');
    }

    public function testOrderCreationRejectsInvalidCustomerId(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 5,
        ]);

        $payload = [
            'customer_id' => 999999,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
    }

    public function testOrderCreationRejectsMissingItemFields(): void
    {
        $customer = Customer::factory()->create();

        $payload = [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => null, 'quantity' => null],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
        $response->assertJsonValidationErrors(['items.0.product_id', 'items.0.quantity']);
    }
}
