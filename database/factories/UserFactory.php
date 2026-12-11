<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

     protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
        'banner_url',
        'foto_url',
        'role',
        'avatar_url',
        'is_blocked',
        'blocked_at',
        'block_reason',
    ];

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('12345678'),
            'role' => 'user',
            'is_blocked' => false,
            'bio' => fake()->paragraph(),
            'avatar_url' => fake()->imageUrl(),
            'banner_url' => fake()->imageUrl(),
            'foto_url' => fake()->imageUrl(),
        ];
    }
}
