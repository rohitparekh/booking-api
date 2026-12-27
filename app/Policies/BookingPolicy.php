<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $this->manage($user, $booking);
    }

    /** Rescheduling, completing, cancelling and invoicing. */
    public function manage(User $user, Booking $booking): bool
    {
        return $user->isAdmin() || $booking->staff_id === $user->id;
    }

    /** Admins can book anyone. Staff can only book themselves. */
    public function assign(User $user, int $staffId): bool
    {
        return $user->isAdmin() || $staffId === $user->id;
    }
}
