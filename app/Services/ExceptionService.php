<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function open(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exception = $shipment->exceptions()->create([
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => ExceptionStatus::OPEN,
                'description' => $data['description'],
                'detected_at' => Carbon::parse($data['detected_at'] ?? now()),
                'reported_by' => $actor->id,
            ]);

            $label = $exception->type->label();

            $this->notifications->toUser(
                $shipment->customer,
                "Issue reported for {$shipment->shipment_number}",
                "{$label} has been reported on your shipment. Our operations team is investigating.",
                'warning',
                $shipment,
            );

            $this->notifications->toStaff(
                "New exception: {$label}",
                "{$label} ({$exception->severity->value}) reported on {$shipment->shipment_number}.",
                'danger',
                $shipment,
                $actor,
            );

            $this->audit->log(
                $actor,
                'exception.opened',
                $exception,
                "Opened {$label} exception for {$shipment->shipment_number}.",
                null,
                [
                    'type' => $exception->type->value,
                    'severity' => $exception->severity->value,
                    'status' => ExceptionStatus::OPEN->value,
                ],
            );

            return $exception;
        });
    }

    /**
     * Update exception status/severity. Status transitions follow
     * OPEN → INVESTIGATING → RESOLVED (OPEN may be resolved directly).
     */
    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $old = [
                'status' => $exception->status->value,
                'severity' => $exception->severity->value,
            ];

            $newStatus = ExceptionStatus::from($data['status']);

            if ($newStatus !== $exception->status && ! $exception->status->canTransitionTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Invalid exception transition {$exception->status->value} → {$newStatus->value}.",
                ]);
            }

            if ($newStatus === ExceptionStatus::RESOLVED && blank($data['resolution_notes'] ?? null)) {
                throw ValidationException::withMessages([
                    'resolution_notes' => 'Resolution notes are required when resolving an exception.',
                ]);
            }

            $exception->status = $newStatus;
            $exception->severity = $data['severity'] ?? $exception->severity;

            if ($newStatus === ExceptionStatus::RESOLVED && $exception->resolved_at === null) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
                $exception->resolution_notes = $data['resolution_notes'];
            } elseif ($newStatus !== ExceptionStatus::RESOLVED) {
                $exception->resolved_at = null;
                $exception->resolved_by = null;
                $exception->resolution_notes = $data['resolution_notes'] ?? $exception->resolution_notes;
            }

            $exception->save();

            $shipment = $exception->shipment;

            $this->notifications->toUser(
                $shipment->customer,
                $newStatus === ExceptionStatus::RESOLVED
                    ? "Issue resolved on {$shipment->shipment_number}"
                    : "Issue update on {$shipment->shipment_number}",
                $newStatus === ExceptionStatus::RESOLVED
                    ? 'The reported issue has been resolved. '.$exception->resolution_notes
                    : "The issue status is now {$newStatus->label()}.",
                $newStatus === ExceptionStatus::RESOLVED ? 'success' : 'info',
                $shipment,
            );

            $this->audit->log(
                $actor,
                'exception.updated',
                $exception,
                "Updated exception #{$exception->id} on {$shipment->shipment_number}.",
                $old,
                [
                    'status' => $exception->status->value,
                    'severity' => $exception->severity->value,
                    'resolution_notes' => $exception->resolution_notes,
                ],
            );

            return $exception;
        });
    }
}
