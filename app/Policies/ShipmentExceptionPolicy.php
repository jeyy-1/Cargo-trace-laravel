<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ShipmentException $exception): bool
    {
        return $user->can('view', $exception->shipment);
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->isStaff();
    }
}
