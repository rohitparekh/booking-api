<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Admins and staff
    Route::get('staff', [StaffController::class, 'index']);
    Route::apiResource('customers', CustomerController::class)->except('destroy');
    Route::apiResource('services', ServiceController::class)->only(['index', 'show']);

    // Staff are limited to their own bookings and invoices by the policies.
    Route::apiResource('bookings', BookingController::class)->except('destroy');
    Route::post('bookings/{booking}/complete', [BookingController::class, 'complete']);
    Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::post('bookings/{booking}/invoice', [InvoiceController::class, 'store']);
    Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);

    // Admins only
    Route::middleware('can:admin')->group(function () {
        Route::post('staff', [StaffController::class, 'store']);
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy']);
        Route::apiResource('services', ServiceController::class)->only(['store', 'update', 'destroy']);
        Route::post('invoices/{invoice}/pay', [InvoiceController::class, 'pay']);
    });
});
