<?php

namespace App\Http\Controllers\Api;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ExceptionResource;
use App\Http\Resources\ShipmentResource;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ShipmentApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
            'carrier_id' => ['nullable', 'integer', Rule::exists('carriers', 'id')],
            'delay' => ['nullable', Rule::in(['on_time', 'delayed'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in(['shipment_number', 'current_status', 'expected_arrival', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('current_status', $status))
            ->when($filters['carrier_id'] ?? null, fn ($query, $carrierId) => $query->where('carrier_id', $carrierId))
            ->when(($filters['delay'] ?? null) === 'delayed', fn ($query) => $query->delayed())
            ->when(($filters['delay'] ?? null) === 'on_time', fn ($query) => $query->onTime())
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('expected_departure', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('expected_departure', '<=', $to))
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return ShipmentResource::collection($shipments);
    }

    public function store(StoreShipmentRequest $request, ShipmentService $service): JsonResponse
    {
        $shipment = $service->create($request->validated(), $request->user());
        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);

        return (new ShipmentResource($shipment))
            ->additional(['message' => 'Shipment created.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
            'creator',
        ]);

        return new ShipmentResource($shipment);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment, ShipmentService $service): ShipmentResource
    {
        $service->update($shipment, $request->validated(), $request->user());

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);

        return (new ShipmentResource($shipment))->additional(['message' => 'Shipment updated.']);
    }

    public function destroy(Request $request, Shipment $shipment, ShipmentService $service): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $service->delete($shipment, $request->user());

        return response()->json(['message' => "Shipment {$number} archived."]);
    }

    public function tracking(Request $request, Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with(['location', 'creator'])->get();

        return TrackingEventResource::collection($events)
            ->additional([
                'meta' => [
                    'shipment_number' => $shipment->shipment_number,
                    'current_status' => $shipment->current_status->value,
                    'events_count' => $events->count(),
                ],
            ]);
    }

    public function storeTracking(
        StoreTrackingEventRequest $request,
        Shipment $shipment,
        TrackingService $service,
    ): JsonResponse {
        $event = $service->record($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event->load('location')))
            ->additional(['message' => 'Tracking event recorded.'])
            ->response()
            ->setStatusCode(201);
    }

    public function exceptions(Request $request, Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        $exceptions = $shipment->exceptions()->with(['reporter', 'resolver'])->get();

        return ExceptionResource::collection($exceptions);
    }

    public function storeException(
        StoreExceptionRequest $request,
        Shipment $shipment,
        ExceptionService $service,
    ): JsonResponse {
        $exception = $service->open($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception->load(['reporter', 'resolver'])))
            ->additional(['message' => 'Exception recorded.'])
            ->response()
            ->setStatusCode(201);
    }
}
