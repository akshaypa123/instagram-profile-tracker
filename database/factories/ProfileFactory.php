<?php

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'platform' => 'instagram',
            'status' => 'pending',
            'followers_count' => fake()->numberBetween(1000, 1000000),
            'following_count' => fake()->numberBetween(100, 10000),
            'posts_count' => fake()->numberBetween(1, 5000),
            'bio' => fake()->sentence(),
            'full_name' => fake()->name(),
            'last_refreshed_at' => now(),
        ];
    }
}