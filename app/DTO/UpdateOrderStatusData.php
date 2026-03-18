<?php

namespace App\DTO;

use App\Models\Order;

readonly class UpdateOrderStatusData
{
    public function __construct(
        public Order $order,
        public string $status,
    ) {
    }
}

