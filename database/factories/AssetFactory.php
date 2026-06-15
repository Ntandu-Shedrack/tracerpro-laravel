<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'category_id' => Category::factory(),
            'barcode' => 'BARCODE-' . fake()->unique()->numberBetween(100000, 999999),
            'values' => [
                'serial_number' => fake()->uuid(),
                'condition' => fake()->randomElement(['new', 'good', 'fair', 'poor']),
            ],
        ];
    }
}
