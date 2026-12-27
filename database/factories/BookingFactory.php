<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addDay()->startOfHour();

        return [
            'customer_id' => Customer::factory(),
            'service_id' => Service::factory(),
            'staff_id' => User::factory(),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'status' => BookingStatus::Confirmed,
            'price_cents' => 5000,
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => BookingStatus::Completed]);
    }
}
