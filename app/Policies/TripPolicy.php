<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TripPolicy
{
    public function view(User $user, Trip $trip): Response
    {
        return $user->id === $trip->user_id ? Response::allow() : Response::denyAsNotFound();
    }

    public function update(User $user, Trip $trip): Response
    {
        return $this->view($user, $trip);
    }

    public function delete(User $user, Trip $trip): Response
    {
        return $this->view($user, $trip);
    }
}
