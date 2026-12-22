<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\RoomBooking;
use App\Models\User;

/**
 * Everyone sees who uses a room and applies for a free slot. Super Admins add, change and delete
 * bookings. Super Admins and the people they appoint approve or refuse applications.
 */
class RoomBookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dashboard.view');
    }

    public function create(User $user): bool
    {
        return $user->can('dashboard.view');
    }

    /** Adds bookings that are approved at once, and changes or deletes any booking. */
    public function manage(User $user): bool
    {
        return $user->hasRole(Role::SuperAdmin);
    }

    /** Approves or refuses applications. */
    public function decide(User $user): bool
    {
        return $this->manage($user) || in_array($user->id, RoomBooking::approverIds(), true);
    }

    public function update(User $user, RoomBooking $booking): bool
    {
        return $this->manage($user);
    }

    public function approve(User $user, RoomBooking $booking): bool
    {
        return $booking->status === BookingStatus::Pending && $this->decide($user);
    }

    /** A refused application is deleted. People also take back their own application. */
    public function delete(User $user, RoomBooking $booking): bool
    {
        return $this->manage($user)
            || ($booking->status === BookingStatus::Pending && ($this->decide($user) || $booking->requested_by === $user->id));
    }
}
