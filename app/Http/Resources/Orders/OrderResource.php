<?php

namespace App\Http\Resources\Orders;

use App\Http\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property string $status
 * @property string $total_amount
 * @property CarbonInterface|null $confirmed_at
 * @property CarbonInterface|null $shipped_at
 * @property CarbonInterface $created_at
 * @property-read Customer|null $customer
 * @property-read Collection<int, OrderItem> $items
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'status' => $this->status,
            'total_amount' => $this->total_amount,
            'confirmed_at' => $this->confirmed_at,
            'shipped_at' => $this->shipped_at,
            'created_at' => $this->created_at,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
