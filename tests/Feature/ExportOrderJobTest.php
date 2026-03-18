<?php

namespace Tests\Feature;

use App\Jobs\ExportOrderJob;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderExport;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Throwable;

class ExportOrderJobTest extends TestCase
{
    use RefreshDatabase;

    public function testExportOrderJobPostsPayload(): void
    {
        Http::fake();
        config(['order_export.url' => 'https://example.test/export']);

        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'price' => 15.00,
            'stock_quantity' => 10,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'confirmed',
            'total_amount' => 30.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 15.00,
            'total_price' => 30.00,
        ]);

        (new ExportOrderJob($order->id))->handle();

        Http::assertSent(function ($request) use ($order) {
            return $request->url() === 'https://example.test/export'
                && $request['id'] === $order->id
                && $request['status'] === 'confirmed';
        });

        $this->assertDatabaseHas('order_exports', [
            'order_id' => $order->id,
            'status' => 'success',
            'attempts' => 1,
            'response_code' => 200,
        ]);
    }

    public function testExportOrderJobMarksFailureOnError(): void
    {
        Http::fake([
            'https://example.test/export' => Http::response('fail', 500),
        ]);
        config(['order_export.url' => 'https://example.test/export']);

        $customer = Customer::factory()->create();
        $product = Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'price' => 15.00,
            'stock_quantity' => 10,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'confirmed',
            'total_amount' => 30.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 15.00,
            'total_price' => 30.00,
        ]);

        $thrown = null;

        try {
            (new ExportOrderJob($order->id))->handle();
        } catch (Throwable $exception) {
            $thrown = $exception;
        }

        $this->assertNotNull($thrown);

        $this->assertDatabaseHas('order_exports', [
            'order_id' => $order->id,
            'status' => 'failed',
            'attempts' => 1,
            'response_code' => 500,
        ]);
    }
}
