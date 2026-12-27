<?php

use App\Models\Booking;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => Sanctum::actingAs(User::factory()->admin()->create()));

it('creates an invoice with tax from a completed booking', function () {
    $booking = Booking::factory()->completed()->create(['price_cents' => 1999]);

    $this->postJson("/api/bookings/{$booking->id}/invoice")
        ->assertCreated()
        ->assertJsonPath('data.subtotal_cents', 1999)
        ->assertJsonPath('data.tax_cents', 400)
        ->assertJsonPath('data.total_cents', 2399)
        ->assertJsonPath('data.status', 'issued');
});

it('uses the price from the time of booking', function () {
    $booking = Booking::factory()->completed()->create(['price_cents' => 5000]);
    $booking->service->update(['price_cents' => 9000]);

    $this->postJson("/api/bookings/{$booking->id}/invoice")->assertJsonPath('data.subtotal_cents', 5000);
});

it('refuses bookings that are not completed', function () {
    $booking = Booking::factory()->create();

    $this->postJson("/api/bookings/{$booking->id}/invoice")->assertConflict();
});

it('creates only one invoice for each booking and marks it paid once', function () {
    $booking = Booking::factory()->completed()->create();
    $id = $this->postJson("/api/bookings/{$booking->id}/invoice")->assertCreated()->json('data.id');

    $this->postJson("/api/bookings/{$booking->id}/invoice")->assertConflict();
    $this->postJson("/api/invoices/{$id}/pay")->assertOk()->assertJsonPath('data.status', 'paid');
    $this->postJson("/api/invoices/{$id}/pay")->assertConflict();
});
