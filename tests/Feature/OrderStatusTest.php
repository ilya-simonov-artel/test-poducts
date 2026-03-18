<?php

namespace Tests\Feature;

use App\Events\OrderConfirmed;
use App\Jobs\ExportOrderJob;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    public function testOrderStatusTransitionDispatchesJob(): void
    {
        Bus::fake();

        $customer = Customer::factory()->create();
        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
            'stock_quantity' => 10,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'new',
            'total_amount' => 0,
        ]);

        $response = $this->patchJson('/api/v1/orders/'.$order->id.'/status', [
            'status' => 'confirmed',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.status', 'confirmed');

        Bus::assertDispatched(ExportOrderJob::class);
    }

    public function testOrderStatusRejectsInvalidTransition(): void
    {
        $customer = Customer::factory()->create();

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'new',
            'total_amount' => 0,
        ]);

        $response = $this->patchJson('/api/v1/orders/'.$order->id.'/status', [
            'status' => 'shipped',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
    }

    public function testOrderStatusRejectsInvalidValue(): void
    {
        $customer = Customer::factory()->create();

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'new',
            'total_amount' => 0,
        ]);

        $response = $this->patchJson('/api/v1/orders/'.$order->id.'/status', [
            'status' => 'unknown-status',
        ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
    }

    public function testOrderStatusDispatchesConfirmedEvent(): void
    {
        Event::fake([OrderConfirmed::class]);

        $customer = Customer::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'new',
            'total_amount' => 0,
        ]);

        $response = $this->patchJson('/api/v1/orders/'.$order->id.'/status', [
            'status' => 'confirmed',
        ]);

        $response->assertOk();
        Event::assertDispatched(OrderConfirmed::class);
    }
}
