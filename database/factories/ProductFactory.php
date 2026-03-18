<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $categoryId = Category::query()->inRandomOrder()->value('id');
        if (!$categoryId) {
            $categoryId = Category::factory()->create()->id;
        }

        return [
            'name' => $this->faker->words(3, true),
            'sku' => strtoupper($this->faker->bothify('SKU-####??')),
            'price' => $this->faker->randomFloat(2, 10, 500),
            'stock_quantity' => $this->faker->numberBetween(5, 100),
            'category_id' => $categoryId,
        ];
    }
}
