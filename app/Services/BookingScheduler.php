<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BookingScheduler
{
    /** PostgreSQL's code for breaking an exclusion constraint. */
    private const OVERLAP_ERROR = '23P01';

    public function book(int $customerId, int $serviceId, int $staffId, string $startsAt): Booking
    {
        $service = Service::findOrFail($serviceId);
        $start = CarbonImmutable::parse($startsAt)->utc();

        return $this->rejectOverlap(fn () => Booking::create([
            'customer_id' => $customerId,
            'service_id' => $service->id,
            'staff_id' => $staffId,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($service->duration_minutes),
            'status' => BookingStatus::Confirmed,
            // Copied, so later price changes do not alter old bookings.
            'price_cents' => $service->price_cents,
        ]));
    }

    public function reschedule(Booking $booking, int $staffId, string $startsAt): Booking
    {
        $start = CarbonImmutable::parse($startsAt)->utc();
        $minutes = (int) $booking->starts_at->diffInMinutes($booking->ends_at);

        return $this->rejectOverlap(function () use ($booking, $staffId, $start, $minutes) {
            $this->lockConfirmed($booking)->update([
                'staff_id' => $staffId,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($minutes),
            ]);

            return $booking->refresh();
        });
    }

    /** Completes or cancels a confirmed booking. */
    public function close(Booking $booking, BookingStatus $status): Booking
    {
        return DB::transaction(function () use ($booking, $status) {
            $this->lockConfirmed($booking)->update(['status' => $status]);

            return $booking->refresh();
        });
    }

    /** Locks the row, so two requests cannot change the same booking at once. */
    private function lockConfirmed(Booking $booking): Booking
    {
        $locked = Booking::lockForUpdate()->findOrFail($booking->id);
        abort_if($locked->status !== BookingStatus::Confirmed, 409, 'Only confirmed bookings can be changed.');

        return $locked;
    }

    /**
     * The database refuses overlapping bookings for the same person.
     * Checking first in PHP would leave a gap between the check and the save,
     * so we try to save and turn the database error into a clear response.
     */
    private function rejectOverlap(Closure $save): Booking
    {
        try {
            return DB::transaction($save);
        } catch (QueryException $exception) {
            abort_if($exception->getCode() === self::OVERLAP_ERROR, 409, 'This person already has a booking at that time.');

            throw $exception;
        }
    }
}
