<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class InvoiceIssuer
{
    public function issue(Booking $booking): Invoice
    {
        abort_if($booking->status !== BookingStatus::Completed, 409, 'Only completed bookings can be invoiced.');

        $taxPercent = config('booking.tax_percent');
        $tax = self::tax($booking->price_cents, $taxPercent);

        try {
            return DB::transaction(fn () => Invoice::create([
                'booking_id' => $booking->id,
                'subtotal_cents' => $booking->price_cents,
                'tax_percent' => $taxPercent,
                'tax_cents' => $tax,
                'total_cents' => $booking->price_cents + $tax,
                'status' => InvoiceStatus::Issued,
                'issued_at' => now(),
            ]));
        } catch (UniqueConstraintViolationException) {
            abort(409, 'This booking already has an invoice.');
        }
    }

    /** Whole cents, with half a cent rounded up. */
    public static function tax(int $subtotalCents, int $taxPercent): int
    {
        return intdiv($subtotalCents * $taxPercent + 50, 100);
    }
}
