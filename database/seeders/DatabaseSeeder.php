<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\InvoiceIssuer;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Invented sample data. Every name and address here is made up. */
class DatabaseSeeder extends Seeder
{
    public function run(InvoiceIssuer $issuer): void
    {
        if (User::exists()) {
            $this->command->info('The database already has data, so nothing was added.');

            return;
        }

        $admin = $this->user('Nadia Sample', 'admin@example.com', Role::Admin, 'demo_admin_password');
        $staff = $this->user('Theo Sample', 'staff@example.com', Role::Staff, 'demo_staff_password');

        $customers = collect(['Ines Example', 'Omar Example', 'Freya Example'])->map(
            fn (string $name, int $index) => Customer::create([
                'name' => $name,
                'email' => 'customer'.($index + 1).'@example.com',
            ]),
        );

        $repair = Service::create(['name' => 'Bike repair', 'duration_minutes' => 90, 'price_cents' => 6500]);
        $tuneUp = Service::create(['name' => 'Quick tune-up', 'duration_minutes' => 30, 'price_cents' => 2500]);

        $today = now()->startOfDay();
        $done = $this->booking($customers[0], $tuneUp, $staff, $today->copy()->addHours(9), BookingStatus::Completed);
        $this->booking($customers[1], $repair, $staff, $today->copy()->addHours(10));
        $this->booking($customers[2], $repair, $admin, $today->copy()->addHours(13));
        $this->booking($customers[0], $tuneUp, $admin, $today->copy()->addDay()->addHours(11));

        $issuer->issue($done);
    }

    private function user(string $name, string $email, Role $role, string $passwordKey): User
    {
        $password = config("booking.$passwordKey")
            ?? throw new RuntimeException('Set '.strtoupper($passwordKey).' in .env before seeding.');

        return User::create(compact('name', 'email', 'role', 'password'));
    }

    private function booking($customer, $service, $staff, $start, $status = BookingStatus::Confirmed): Booking
    {
        return Booking::create([
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'staff_id' => $staff->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
            'status' => $status,
            'price_cents' => $service->price_cents,
        ]);
    }
}
