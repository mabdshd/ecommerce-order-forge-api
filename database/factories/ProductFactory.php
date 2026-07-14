<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<\App\Models\Product> */
final class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'sku' => 'SKU-'.Str::upper(Str::random(10)),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(14),
            'price_minor' => fake()->numberBetween(1000, 50000),
            'currency' => 'USD',
            'is_active' => true,
        ];
    }
}
