<?php

namespace App\Services;

use App\DTO\ProductSearchData;
use App\Http\Resources\Products\ProductCollection;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductService
{
    public function search(ProductSearchData $data): ProductCollection
    {
        $query = Product::query()
            ->with('category')
            ->categoryId($data->categoryId)
            ->search($data->query);

        if ($data->sortBy) {
            $query->orderBy($data->sortBy, $data->sortDirection ?? 'asc');
        }

        $cacheKey = 'products:' . md5(json_encode([
            'category_id' => $data->categoryId,
            'query' => $data->query ?? '',
            'sort_by' => $data->sortBy,
            'sort_direction' => $data->sortDirection,
            'per_page' => $data->perPage,
            'page' => $data->page,
        ]));

        return Cache::tags('products')->remember($cacheKey, now()->addMinutes(5), function () use ($query, $data) {
            $paginator = $query->paginate($data->perPage, ['*'], 'page', $data->page);

            return new ProductCollection($paginator);
        });
    }
}
