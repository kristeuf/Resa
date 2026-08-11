<?php

namespace App\Policies;

use App\Models\ReservationComment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReservationCommentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ReservationComment $reservationComment): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ReservationComment $reservationComment): bool
    {
        // Seul l'auteur du commentaire ou un administrateur peut le modifier
        return ($user->id === $reservationComment->user_id);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ReservationComment $reservationComment): bool
    {
        return ($user->id === $reservationComment->user_id) || ($user->is_manager ?? false)  || ($user->is_admin ?? false);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, ReservationComment $reservationComment): bool
    {
        return ($user->is_manager ?? false)  || ($user->is_admin ?? false);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, ReservationComment $reservationComment): bool
    {
        return ($user->is_manager ?? false)  || ($user->is_admin ?? false);
    }
}
