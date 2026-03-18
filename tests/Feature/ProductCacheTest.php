<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductCacheTest extends TestCase
{
    use RefreshDatabase;

    public function testProductSearchUsesCache(): void
    {
        $category = Category::factory()->create();
        Product::factory(2)->create(['category_id' => $category->id]);

        Cache::shouldReceive('tags')
            ->with('products')
            ->andReturnSelf();
        Cache::shouldReceive('remember')
            ->once()
            ->andReturnUsing(fn ($key, $ttl, $callback) => $callback());

        $response = $this->getJson('/api/v1/products');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    public function testProductCacheInvalidatesOnSave(): void
    {
        $category = Category::factory()->create();

        Cache::shouldReceive('tags')
            ->with('products')
            ->andReturnSelf();
        Cache::shouldReceive('flush')->once();

        Product::factory()->create(['category_id' => $category->id]);
    }
}
