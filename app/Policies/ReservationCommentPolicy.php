<?php

namespace App\Policies;

use App\Models\ReservationComment;
use App\Models\User;

class ReservationCommentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ReservationComment $reservationComment): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Un commentaire n'est modifiable que par son auteur : il fait foi dans le
     * suivi client, un tiers ne doit pas pouvoir le réécrire.
     */
    public function update(User $user, ReservationComment $reservationComment): bool
    {
        return $user->id === $reservationComment->user_id;
    }

    public function delete(User $user, ReservationComment $reservationComment): bool
    {
        return $user->id === $reservationComment->user_id
            || $user->is_manager
            || $user->is_admin;
    }

    public function restore(User $user, ReservationComment $reservationComment): bool
    {
        return $user->is_manager || $user->is_admin;
    }

    public function forceDelete(User $user, ReservationComment $reservationComment): bool
    {
        return $user->is_admin;
    }
}
