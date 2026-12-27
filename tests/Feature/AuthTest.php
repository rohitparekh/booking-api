<?php

use App\Models\User;

it('logs in and out with a token', function () {
    $user = User::factory()->create();

    $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'test-password'])
        ->assertOk()
        ->assertJsonPath('user.role', 'staff')
        ->json('token');

    $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $user->id);
    $this->withToken($token)->postJson('/api/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('gives the same error for a wrong password and an unknown email', function () {
    $user = User::factory()->create();

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The email or password is incorrect.');
    }
});

it('limits login attempts', function () {
    $attempt = fn () => $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);

    foreach (range(1, 5) as $_) {
        $attempt()->assertUnprocessable();
    }

    $attempt()->assertTooManyRequests();
});
