<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Sample service', 'duration_minutes' => 60, 'price_cents' => 5000, 'active' => true];
    }
}
