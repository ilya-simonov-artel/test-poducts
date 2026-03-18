<?php

namespace App\Http\Requests\Products;

use App\DTO\ProductSearchData;
use App\Http\Requests\BaseApiRequest;
use Illuminate\Validation\Rule;

class ProductSearchRequest extends BaseApiRequest
{
    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'query' => ['sometimes', 'string', 'max:255'],
            'sort_by' => [
                'nullable',
                'required_with:sort_direction',
                Rule::in(['name', 'sku', 'price', 'stock_quantity', 'created_at'])
            ],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toDto(): ProductSearchData
    {
        $search = $this->queryString();

        $sortBy = $this->sortBy();
        $sortDirection = $this->sortDirection();

        return new ProductSearchData(
            $this->has('category_id') ? $this->integer('category_id') : null,
            $search,
            $this->perPage(),
            $this->page(),
            $sortBy,
            $sortBy ? $sortDirection : null,
        );
    }
}
