<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderExport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderExport>
 */
class OrderExportFactory extends Factory
{
    protected $model = OrderExport::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'status' => 'pending',
            'attempts' => 0,
            'last_attempt_at' => null,
            'response_code' => null,
            'last_error' => null,
        ];
    }
}

