<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSearchShowTest extends TestCase
{
    use RefreshDatabase;

    public function testOrderSearchFiltersAndIncludesRelations(): void
    {
        $category = Category::factory()->create();
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();

        $order = $this->createOrderWithItems($customer, 'confirmed', now()->subDays(2));
        $this->createOrderWithItems($otherCustomer, 'new', now()->subDays(10));

        $response = $this->getJson(
            '/api/v1/orders?status=confirmed&customer_id='
            .$customer->id.'&date_from='.now()->subDays(5)->toDateString()
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $order->id);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['customer', 'items'],
            ],
        ]);
    }

    public function testOrderShowReturnsDetails(): void
    {
        $customer = Customer::factory()->create();
        $order = $this->createOrderWithItems($customer, 'new', now());

        $response = $this->getJson('/api/v1/orders/'.$order->id);

        $response->assertOk();
        $response->assertJsonPath('data.id', $order->id);
        $response->assertJsonStructure([
            'data' => ['customer', 'items'],
        ]);
    }

    public function testOrderSearchFiltersByDateRange(): void
    {
        $customer = Customer::factory()->create();

        $inRangeDate = Carbon::parse('2026-03-10 10:00:00');
        $outOfRangeDate = Carbon::parse('2026-02-20 10:00:00');

        $inRange = $this->createOrderWithItems($customer, 'new', $inRangeDate);
        $this->createOrderWithItems($customer, 'new', $outOfRangeDate);

        $response = $this->getJson('/api/v1/orders?date_from=2026-03-08&date_to=2026-03-12');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $inRange->id);
    }

    public function testOrderSearchSortsByCreatedAtDescending(): void
    {
        $customer = Customer::factory()->create();

        $older = $this->createOrderWithItems($customer, 'new', Carbon::parse('2026-03-10 10:00:00'));
        $newer = $this->createOrderWithItems($customer, 'new', Carbon::parse('2026-03-12 12:00:00'));

        $response = $this->getJson('/api/v1/orders?sort_by=created_at&sort_direction=desc');

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $newer->id);
        $response->assertJsonPath('data.1.id', $older->id);
    }

    public function testOrderSearchSortsByTotalAmountAscending(): void
    {
        $customer = Customer::factory()->create();

        $low = $this->createOrderWithItems($customer, 'new', Carbon::parse('2026-03-10 10:00:00'));
        $high = $this->createOrderWithItems($customer, 'new', Carbon::parse('2026-03-10 10:05:00'));

        $low->update(['total_amount' => 10.00]);
        $high->update(['total_amount' => 25.50]);

        $response = $this->getJson('/api/v1/orders?sort_by=total_amount');

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $low->id);
        $response->assertJsonPath('data.1.id', $high->id);
    }

    public function testOrderSearchRejectsSortDirectionWithoutField(): void
    {
        $response = $this->getJson('/api/v1/orders?sort_direction=desc');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['sort_by']);
    }

    private function createOrderWithItems(Customer $customer, string $status, $createdAt): Order
    {
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'price' => 10.00,
            'stock_quantity' => 50,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => $status,
            'total_amount' => 20.00,
        ]);

        $order->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 10.00,
            'total_price' => 20.00,
        ]);

        return $order;
    }
}

