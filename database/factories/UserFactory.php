<?php

namespace Database\Factories;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'test-password',
            'role' => Role::Staff,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }
}
