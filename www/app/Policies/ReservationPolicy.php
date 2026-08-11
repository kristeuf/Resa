<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Une réservation n'est consultable que depuis sa propre boutique.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        return $this->sameShop($user, $reservation);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $this->sameShop($user, $reservation);
    }

    /**
     * L'auteur de la réservation, un responsable de la boutique ou un
     * administrateur. La colonne est `created_by` : le test portait sur
     * `user_id`, qui n'existe pas, et rendait la condition toujours fausse.
     */
    public function delete(User $user, Reservation $reservation): bool
    {
        if ($user->is_admin) {
            return true;
        }

        if (! $this->sameShop($user, $reservation)) {
            return false;
        }

        return $user->id === $reservation->created_by || $user->is_manager;
    }

    public function restore(User $user, Reservation $reservation): bool
    {
        return $user->is_admin || ($user->is_manager && $this->sameShop($user, $reservation));
    }

    public function forceDelete(User $user, Reservation $reservation): bool
    {
        return $user->is_admin;
    }

    /**
     * Un administrateur voit l'ensemble du réseau ; les autres sont limités à
     * la boutique à laquelle ils sont rattachés.
     */
    private function sameShop(User $user, Reservation $reservation): bool
    {
        return $user->is_admin
            || $user->shop_id === null
            || $user->shop_id === $reservation->shop_id;
    }
}
