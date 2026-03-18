<?php

namespace Tests\Feature;

use App\DTO\ProductSearchData;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function testProductSearchFiltersByCategoryAndSearch(): void
    {
        $engine = Category::factory()->named('engine')->create();
        $brakes = Category::factory()->named('brakes')->create();

        Product::factory()->create([
            'name' => 'Engine Bolt',
            'sku' => 'ENG-001',
            'category_id' => $engine->id,
        ]);

        Product::factory()->create([
            'name' => 'Brake Pad',
            'sku' => 'BRK-777',
            'category_id' => $brakes->id,
        ]);

        $response = $this->getJson('/api/v1/products?category_id='.$engine->id.'&query=bolt');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'Engine Bolt');
    }

    public function testProductSearchPaginates(): void
    {
        $category = Category::factory()->create();
        Product::factory(3)->create(['category_id' => $category->id]);

        $response = $this->getJson('/api/v1/products?per_page=2');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $response->assertJsonPath('meta.per_page', 2);
    }

    public function testProductSearchSortsByFieldWithDefaultDirection(): void
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'name' => 'Zeta Part',
            'sku' => 'Z-999',
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Alpha Part',
            'sku' => 'A-001',
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/v1/products?sort_by=name');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Alpha Part');
        $response->assertJsonPath('data.1.name', 'Zeta Part');
    }

    public function testProductSearchSortsByFieldWithDescendingDirection(): void
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'name' => 'Alpha Part',
            'sku' => 'A-001',
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Zeta Part',
            'sku' => 'Z-999',
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/v1/products?sort_by=name&sort_direction=desc');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Zeta Part');
        $response->assertJsonPath('data.1.name', 'Alpha Part');
    }

    public function testProductSearchRejectsSortDirectionWithoutField(): void
    {
        $response = $this->getJson('/api/v1/products?sort_direction=desc');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['sort_by']);
    }

    public function testProductSearchSortsByPriceDescending(): void
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'name' => 'Cheap Part',
            'sku' => 'C-001',
            'price' => '10.00',
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Expensive Part',
            'sku' => 'E-999',
            'price' => '250.50',
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/v1/products?sort_by=price&sort_direction=desc');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Expensive Part');
        $response->assertJsonPath('data.1.name', 'Cheap Part');
    }

    public function testProductSearchSortsByPriceDescendingWithFormattedValues(): void
    {
        $category = Category::factory()->create();

        Product::factory()->create([
            'name' => 'Price Ten',
            'sku' => 'P-100',
            'price' => '10.00',
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Price Nine Ninety Nine',
            'sku' => 'P-099',
            'price' => '9.99',
            'category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/v1/products?sort_by=price&sort_direction=desc');

        $response->assertOk();
        $response->assertJsonPath('data.0.name', 'Price Ten');
        $response->assertJsonPath('data.1.name', 'Price Nine Ninety Nine');
    }

    public function testProductSearchUsesCacheForRepeatedRequest(): void
    {
        $category = Category::factory()->create();
        Product::factory(2)->create(['category_id' => $category->id]);

        $data = new ProductSearchData($category->id, null, 15, 1, null, null);
        $service = app(ProductService::class);

        $cacheStub = new class {
            public int $calls = 0;
            private array $store = [];

            public function remember(string $key, $ttl, callable $callback)
            {
                if (!array_key_exists($key, $this->store)) {
                    $this->calls++;
                    $this->store[$key] = $callback();
                }

                return $this->store[$key];
            }

            public function flush(): bool
            {
                $this->store = [];

                return true;
            }
        };

        Cache::shouldReceive('tags')
            ->with('products')
            ->andReturn($cacheStub)
            ->atLeast()
            ->once();

        $first = $service->search($data);
        $second = $service->search($data);

        $this->assertSame(1, $cacheStub->calls);
        $this->assertSame($first, $second);
    }
}
