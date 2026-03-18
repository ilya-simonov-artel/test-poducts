<?php

namespace App\Http\Requests\Orders;

use App\DTO\CreateOrderData;
use App\DTO\OrderItemData;
use App\Http\Requests\BaseApiRequest;

class StoreOrderRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function toDto(): CreateOrderData
    {
        $items = array_map(
            fn (array $item) => new OrderItemData(
                (int) $item['product_id'],
                (int) $item['quantity'],
            ),
            $this->validated('items')
        );

        return new CreateOrderData(
            $this->integer('customer_id'),
            $items
        );
    }
}
