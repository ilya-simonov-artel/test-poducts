<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = config('categories.seed', []);

        foreach ($categories as $name) {
            Category::factory()->named($name)->create();
        }

        Customer::factory(100)->create();
        Product::factory(1000)->create();
    }
}
