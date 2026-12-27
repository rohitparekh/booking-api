<?php

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\InvoiceIssuer;
use Laravel\Sanctum\Sanctum;

it('requires a token', function (string $method, string $path) {
    // A plain request, to check that errors are JSON without an Accept header.
    $this->call($method, $path)->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
})->with([
    ['GET', '/api/me'],
    ['GET', '/api/staff'],
    ['GET', '/api/customers'],
    ['GET', '/api/services'],
    ['GET', '/api/bookings'],
    ['POST', '/api/bookings'],
    ['GET', '/api/invoices'],
]);

it('keeps admin actions away from staff', function () {
    Sanctum::actingAs(User::factory()->create());
    $customer = Customer::factory()->create();
    $service = Service::factory()->create();
    $invoice = app(InvoiceIssuer::class)->issue(Booking::factory()->completed()->create());

    $this->postJson('/api/staff')->assertForbidden();
    $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();
    $this->postJson('/api/services')->assertForbidden();
    $this->putJson("/api/services/{$service->id}")->assertForbidden();
    $this->deleteJson("/api/services/{$service->id}")->assertForbidden();
    $this->postJson("/api/invoices/{$invoice->id}/pay")->assertForbidden();
});

it('hides other people\'s bookings and invoices from staff', function () {
    Sanctum::actingAs($staff = User::factory()->create());
    $own = Booking::factory()->create(['staff_id' => $staff->id]);
    $other = Booking::factory()->completed()->create();
    $invoice = app(InvoiceIssuer::class)->issue($other);

    $this->getJson('/api/bookings')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id);
    $this->getJson('/api/invoices')->assertJsonCount(0, 'data');

    $this->getJson("/api/bookings/{$other->id}")->assertForbidden();
    $this->postJson("/api/bookings/{$other->id}/complete")->assertForbidden();
    $this->postJson("/api/bookings/{$other->id}/cancel")->assertForbidden();
    $this->postJson("/api/bookings/{$other->id}/invoice")->assertForbidden();
    $this->getJson("/api/invoices/{$invoice->id}")->assertForbidden();
});

it('stops staff from booking someone else', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/bookings', [
        'customer_id' => Customer::factory()->create()->id,
        'service_id' => Service::factory()->create()->id,
        'staff_id' => User::factory()->create()->id,
        'starts_at' => now()->addDay()->toIso8601String(),
    ])->assertForbidden();
});

it('lets admins manage services', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/services', ['name' => 'Fitting', 'duration_minutes' => 45, 'price_cents' => 4000])
        ->assertCreated()
        ->assertJsonPath('data.active', true);
});
