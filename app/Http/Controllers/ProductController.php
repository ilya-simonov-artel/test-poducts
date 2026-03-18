<?php

namespace App\Http\Controllers;

use App\Http\Requests\Products\ProductSearchRequest;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService)
    {
    }

    public function search(ProductSearchRequest $request): JsonResponse
    {
        return $this->productService
            ->search($request->toDto())
            ->response();
    }
}
