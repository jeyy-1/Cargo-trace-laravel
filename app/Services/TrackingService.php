<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Append a tracking event and (when needed) advance the shipment status.
     *
     * Hard guarantees, enforced inside one DB transaction:
     *  1. events are append-only (there is no update/delete path)
     *  2. event_time can never go backwards
     *  3. status changes must follow ShipmentStatus::allowedTransitions()
     *  4. a DELIVERED shipment is terminal
     */
    public function record(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $locked = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);

            $status = $data['status'] instanceof ShipmentStatus
                ? $data['status']
                : ShipmentStatus::from($data['status']);

            $eventTime = Carbon::parse($data['event_time']);

            if ($locked->current_status === ShipmentStatus::DELIVERED) {
                throw ValidationException::withMessages([
                    'status' => 'This shipment is already delivered. The lifecycle is final.',
                ]);
            }

            $lastEvent = $locked->trackingEvents()
                ->reorder()
                ->orderByDesc('event_time')
                ->orderByDesc('id')
                ->first();

            if ($lastEvent !== null) {
                if ($eventTime->lt($lastEvent->event_time)) {
                    throw ValidationException::withMessages([
                        'event_time' => 'Event time cannot be earlier than the latest tracking event ('
                            .$lastEvent->event_time->format('d M Y H:i').').',
                    ]);
                }

                if ($eventTime->equalTo($lastEvent->event_time) && $status !== $lastEvent->status) {
                    throw ValidationException::withMessages([
                        'event_time' => 'A status change must happen after the latest event at '
                            .$lastEvent->event_time->format('d M Y H:i').'.',
                    ]);
                }
            }

            $oldStatus = $locked->current_status;

            if ($status !== $oldStatus && ! $oldStatus->canTransitionTo($status)) {
                $allowed = collect($oldStatus->allowedTransitions())
                    ->map(fn (ShipmentStatus $s) => $s->value)
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'status' => "Invalid transition {$oldStatus->value} → {$status->value}. "
                        .($allowed !== '' ? "Allowed next status: {$allowed}." : 'No further status is allowed.'),
                ]);
            }

            $location = isset($data['location_id']) ? Location::find($data['location_id']) : null;
            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;

            $event = $locked->trackingEvents()->create([
                'status' => $status,
                'location_id' => $location?->id,
                'location_name' => $data['location_name'] ?? $location?->name ?? 'In transit',
                'latitude' => $latitude,
                'longitude' => $longitude,
                'event_time' => $eventTime,
                'description' => $data['description'] ?? null,
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $locked->current_status = $status;

            if ($latitude !== null && $longitude !== null) {
                $locked->current_latitude = $latitude;
                $locked->current_longitude = $longitude;
            }

            if (! empty($data['estimated_arrival'])) {
                $locked->estimated_arrival = Carbon::parse($data['estimated_arrival']);
            }

            if ($status === ShipmentStatus::DELIVERED) {
                $locked->actual_arrival = $eventTime;
            }

            $locked->save();

            $this->notifications->toUser(
                $locked->customer,
                "Shipment {$locked->shipment_number} – {$status->label()}",
                "Your shipment is now {$status->label()} at {$event->placeLabel()}.",
                $status === ShipmentStatus::DELIVERED ? 'success' : 'info',
                $locked,
            );

            $this->audit->log(
                $actor,
                'tracking.created',
                $locked,
                "Added {$status->value} event for {$locked->shipment_number}.",
                ['status' => $oldStatus->value],
                [
                    'status' => $status->value,
                    'event_time' => $eventTime->toDateTimeString(),
                    'location' => $event->placeLabel(),
                ],
            );

            return $event->load('location');
        });
    }
}
