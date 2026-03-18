<?php

namespace App\DTO;

readonly class ProductSearchData
{
    public function __construct(
        public ?int $categoryId,
        public ?string $query,
        public int $perPage,
        public int $page,
        public ?string $sortBy,
        public ?string $sortDirection,
    ) {
    }
}
