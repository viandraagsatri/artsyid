<?php

namespace Database\Factories;

use App\Models\ArtistProfile;
use App\Models\Category;
use App\Models\CommissionMenu;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommissionMenu>
 */
class CommissionMenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    public function definition(): array
    {
        return [
            'artist_id' => User::where('role', 'artist')->inRandomOrder()->first()->id,
            'category_id' => Category::inRandomOrder()->first()->id,
            'title' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'base_price' => fake()->numberBetween(100000, 1000000),
            'estimated_days' => fake()->numberBetween(1, 7),
            'max_revision' => fake()->numberBetween(0, 4),
            'dp_percentage' => 50,
            'available_slots' => fake()->numberBetween(1, 5),
            'request_type' => fake()->randomElement(['custom', 'instant']),
            'is_active' => fake()->boolean(),
        ];
    }
}
