<?php

namespace App\Services;

use App\DTO\CreateOrderData;
use App\DTO\OrderItemData;
use App\DTO\OrderSearchData;
use App\DTO\UpdateOrderStatusData;
use App\Enums\OrderStatus;
use App\Events\OrderConfirmed;
use App\Http\Resources\Orders\OrderCollection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    /**
     * @throws Throwable
     */
    public function createOrder(CreateOrderData $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $items = $this->normalizeItems($data->items);
            $products = $this->lockProducts($items);

            $this->ensureStockAvailable($products, $items);

            $order = Order::create([
                'customer_id' => $data->customerId,
                'status' => OrderStatus::New->value,
                'total_amount' => 0,
            ]);

            $totalAmount = 0.0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $unitPrice = (float) $product->price;
                $totalPrice = round($unitPrice * $item['quantity'], 2);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'total_price' => number_format($totalPrice, 2, '.', ''),
                ]);

                $product->decrement('stock_quantity', $item['quantity']);
                $totalAmount = round($totalAmount + $totalPrice, 2);
            }

            $order->update(['total_amount' => number_format($totalAmount, 2, '.', '')]);

            return $order;
        });
    }

    public function updateStatus(UpdateOrderStatusData $data): Order
    {
        $order = $data->order;
        $status = $data->status;

        if (!OrderStatus::canTransition($order->status, $status)) {
            throw ValidationException::withMessages([
                'status' => ['Invalid status transition.'],
            ]);
        }

        $payload = ['status' => $status];

        if ($status === OrderStatus::Confirmed->value) {
            $payload['confirmed_at'] = now();
        }

        if ($status === OrderStatus::Shipped->value) {
            $payload['shipped_at'] = now();
        }

        $order->update($payload);

        if ($status === OrderStatus::Confirmed->value) {
            event(new OrderConfirmed($order));
        }

        return $order;
    }

    public function search(OrderSearchData $data): OrderCollection
    {
        $query = Order::query()
            ->with(['customer', 'items.product'])
            ->status($data->status)
            ->customerId($data->customerId)
            ->dateFrom($data->dateFrom)
            ->dateTo($data->dateTo);

        if ($data->sortBy) {
            $query->orderBy($data->sortBy, $data->sortDirection ?? 'asc');
        }

        return new OrderCollection(
            $query->paginate($data->perPage, ['*'], 'page', $data->page)
        );
    }

    /**
     * @param array<int, OrderItemData> $items
     * @return array<int, array{product_id:int, quantity:int}>
     */
    private function normalizeItems(array $items): array
    {
        $grouped = [];

        foreach ($items as $item) {
            $productId = $item->productId;
            $quantity = $item->quantity;
            $grouped[$productId] = ($grouped[$productId] ?? 0) + $quantity;
        }

        return Arr::map($grouped, fn (int $quantity, int $productId) => [
            'product_id' => $productId,
            'quantity' => $quantity,
        ]);
    }

    /**
     * @param array<int, array{product_id:int, quantity:int}> $items
     */
    private function lockProducts(array $items): Collection
    {
        $productIds = array_column($items, 'product_id');

        return Product::query()
            ->whereIn('id', $productIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * @param Collection<int, Product> $products
     * @param array<int, array{product_id:int, quantity:int}> $items
     */
    private function ensureStockAvailable(Collection $products, array $items): void
    {
        foreach ($items as $item) {
            $product = $products->get($item['product_id']);

            if (!$product) {
                throw ValidationException::withMessages([
                    'items' => ['Product not found.'],
                ]);
            }

            if ($product->stock_quantity < $item['quantity']) {
                throw ValidationException::withMessages([
                    'items' => ["Insufficient stock for product $product->id."]
                ]);
            }
        }
    }

    public function show(Order $order): Order
    {
        return $this->loadRelations($order);
    }

    /**
     * @throws Throwable
     */
    public function createAndLoad(CreateOrderData $data): Order
    {
        return $this->loadRelations($this->createOrder($data));
    }

    public function updateStatusAndLoad(UpdateOrderStatusData $data): Order
    {
        return $this->loadRelations($this->updateStatus($data));
    }

    private function loadRelations(Order $order): Order
    {
        $order->load(['customer', 'items.product']);

        return $order;
    }
}
