<?php

namespace Database\Factories;

use App\Models\CommissionMenu;
use App\Models\CommissionSample;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommissionSample>
 */
class CommissionSampleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    public function definition(): array
    {
        return [
            'commission_menu_id' => CommissionMenu::inRandomOrder()->first()->id,
            'image_url' => "https://picsum.photos/800/600?random=" . fake()->unique()->numberBetween(1, 1000),
        ];
    }
}
