<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function toUser(
        User $user,
        string $title,
        string $message,
        string $type = 'info',
        ?Shipment $shipment = null,
    ): Notification {
        return Notification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'shipment_id' => $shipment?->id,
        ]);
    }

    /** Notify every active admin/operator, optionally skipping the actor. */
    public function toStaff(
        string $title,
        string $message,
        string $type = 'info',
        ?Shipment $shipment = null,
        ?User $except = null,
    ): int {
        $recipients = User::query()
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::OPERATOR->value])
            ->where('is_active', true)
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))
            ->get();

        foreach ($recipients as $recipient) {
            $this->toUser($recipient, $title, $message, $type, $shipment);
        }

        return $recipients->count();
    }
}
