<?php

namespace App\DTO;

use Illuminate\Support\Carbon;

readonly class OrderSearchData
{
    public function __construct(
        public ?string $status,
        public ?int $customerId,
        public ?Carbon $dateFrom,
        public ?Carbon $dateTo,
        public int $perPage,
        public int $page,
        public ?string $sortBy,
        public ?string $sortDirection,
    ) {
    }
}
