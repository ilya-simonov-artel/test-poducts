<?php

namespace App\DTO;

readonly class CreateOrderData
{
    /**
     * @param array<int, OrderItemData> $items
     */
    public function __construct(
        public int $customerId,
        public array $items,
    ) {
    }
}
