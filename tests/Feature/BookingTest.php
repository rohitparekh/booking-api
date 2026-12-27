<?php

use App\Mail\BookingConfirmed;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->staff = User::factory()->create();
    $this->day = now()->addDay()->startOfDay();

    $this->book = fn (string $time, array $changes = []) => $this->postJson('/api/bookings', [
        'customer_id' => Customer::factory()->create()->id,
        'service_id' => Service::factory()->create(['duration_minutes' => 60])->id,
        'staff_id' => $this->staff->id,
        'starts_at' => $this->day->copy()->setTimeFromTimeString($time)->toIso8601String(),
        ...$changes,
    ]);
});

it('creates a booking and queues the confirmation email', function () {
    ($this->book)('10:00')
        ->assertCreated()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.ends_at', $this->day->copy()->setTime(11, 0)->toIso8601String());

    Mail::assertQueued(BookingConfirmed::class, 1);
});

it('converts other time zones to UTC', function () {
    $date = $this->day->toDateString();

    ($this->book)('00:00', ['starts_at' => "{$date}T14:00:00+02:00"])
        ->assertCreated()
        ->assertJsonPath('data.starts_at', "{$date}T12:00:00+00:00");
});

it('rejects overlapping bookings for the same person', function (string $time) {
    ($this->book)('10:00')->assertCreated();

    ($this->book)($time)
        ->assertConflict()
        ->assertJson(['message' => 'This person already has a booking at that time.']);

    expect(Booking::count())->toBe(1);
    Mail::assertQueued(BookingConfirmed::class, 1);
})->with(['the same time' => '10:00', 'starts during' => '10:30', 'ends during' => '09:30']);

it('allows bookings that touch, use another person or replace a cancelled one', function () {
    $id = ($this->book)('10:00')->assertCreated()->json('data.id');

    ($this->book)('11:00')->assertCreated();
    ($this->book)('10:00', ['staff_id' => User::factory()->create()->id])->assertCreated();

    $this->postJson("/api/bookings/{$id}/cancel")->assertOk();
    ($this->book)('10:00')->assertCreated();
});

it('has a database rule that blocks overlaps even without the API', function () {
    $booking = Booking::factory()->create();

    expect(fn () => Booking::factory()->create(['staff_id' => $booking->staff_id]))
        ->toThrow(QueryException::class, 'bookings_no_overlap');
});

it('does not reschedule into a taken slot', function () {
    ($this->book)('10:00')->assertCreated();
    $id = ($this->book)('14:00')->assertCreated()->json('data.id');

    $move = fn (string $time) => $this->putJson("/api/bookings/{$id}", [
        'starts_at' => $this->day->copy()->setTimeFromTimeString($time)->toIso8601String(),
    ]);

    $move('10:30')->assertConflict();
    $move('14:30')->assertOk();
});

it('does not change a booking that is already closed', function () {
    $booking = Booking::factory()->completed()->create();

    $this->postJson("/api/bookings/{$booking->id}/cancel")->assertConflict();
});

it('validates new bookings', function (array $changes, string $field) {
    ($this->book)('10:00', $changes)->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'an unknown customer' => [['customer_id' => 0], 'customer_id'],
    'a time in the past' => [['starts_at' => '2020-01-01T10:00:00Z'], 'starts_at'],
    'a time without an offset' => [['starts_at' => '2099-01-01 10:00'], 'starts_at'],
]);

it('filters and paginates', function () {
    Booking::factory()->count(3)->create();
    Booking::factory()->completed()->create();

    $this->getJson('/api/bookings?status=confirmed&per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3);

    $this->getJson('/api/bookings?status=nope')->assertUnprocessable();
    $this->getJson('/api/bookings/999999')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
});
