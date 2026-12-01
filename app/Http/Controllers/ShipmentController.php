<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
            'carrier_id' => ['nullable', 'integer'],
            'delay' => ['nullable', Rule::in(['on_time', 'delayed'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in(['shipment_number', 'current_status', 'expected_arrival', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in([10, 25, 50])],
        ]);

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 10);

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
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'carriers' => Carrier::orderBy('name')->get(['id', 'name']),
            'statuses' => ShipmentStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', $this->formOptions($request->user()));
    }

    public function store(StoreShipmentRequest $request, ShipmentService $service): RedirectResponse
    {
        $shipment = $service->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Shipment $shipment, EtaService $eta): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'creator',
            'trackingEvents.location',
            'trackingEvents.creator',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $delay = $eta->analyze($shipment);

        $latestLocatedEvent = $shipment->trackingEvents
            ->filter(fn ($event) => $event->hasCoordinates())
            ->last();

        $currentLat = $shipment->current_latitude ?? $latestLocatedEvent?->latitude;
        $currentLng = $shipment->current_longitude ?? $latestLocatedEvent?->longitude;

        $timeline = $this->buildTimeline($shipment);

        $allowedStatuses = collect([$shipment->current_status, ...$shipment->current_status->allowedTransitions()])
            ->unique(fn (ShipmentStatus $status) => $status->value)
            ->values();

        $mapData = [
            'origin' => $this->locationPayload($shipment->origin),
            'destination' => $this->locationPayload($shipment->destination),
            'current' => $currentLat !== null && $currentLng !== null
                ? ['lat' => (float) $currentLat, 'lng' => (float) $currentLng]
                : null,
            'points' => $shipment->trackingEvents
                ->filter(fn ($event) => $event->hasCoordinates())
                ->map(fn ($event) => [
                    'lat' => $event->latitude,
                    'lng' => $event->longitude,
                    'status' => $event->status->value,
                    'label' => $event->status->label(),
                    'place' => $event->placeLabel(),
                    'time' => $event->event_time->format('d M Y H:i'),
                    'description' => $event->description,
                    'is_exception' => $event->is_exception,
                ])
                ->values()
                ->all(),
            'current_label' => $shipment->current_status->label(),
            'shipment_number' => $shipment->shipment_number,
        ];

        return view('shipments.show', [
            'shipment' => $shipment,
            'delay' => $delay,
            'timeline' => $timeline,
            'allowedStatuses' => $allowedStatuses,
            'locations' => Location::orderBy('country')->orderBy('name')->get(),
            'exceptionTypes' => ExceptionType::cases(),
            'exceptionSeverities' => ExceptionSeverity::cases(),
            'mapData' => $mapData,
        ]);
    }

    public function edit(Request $request, Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $shipment->load('items');

        return view('shipments.edit', [
            ...$this->formOptions($request->user()),
            'shipment' => $shipment,
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment, ShipmentService $service): RedirectResponse
    {
        $service->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Shipment details updated.');
    }

    public function destroy(Request $request, Shipment $shipment, ShipmentService $service): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $service->delete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$number} archived.");
    }

    public function addTracking(
        StoreTrackingEventRequest $request,
        Shipment $shipment,
        TrackingService $service,
    ): RedirectResponse {
        $event = $service->record($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Tracking event recorded: {$event->status->label()}.");
    }

    public function addException(
        StoreExceptionRequest $request,
        Shipment $shipment,
        ExceptionService $service,
    ): RedirectResponse {
        $exception = $service->open($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "{$exception->type->label()} exception recorded.");
    }

    public function weather(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->loadMissing('trackingEvents');

        $latestLocatedEvent = $shipment->trackingEvents
            ->filter(fn ($event) => $event->hasCoordinates())
            ->last();

        $latitude = $shipment->current_latitude ?? $latestLocatedEvent?->latitude ?? $shipment->destination?->latitude;
        $longitude = $shipment->current_longitude ?? $latestLocatedEvent?->longitude ?? $shipment->destination?->longitude;

        $label = $shipment->current_latitude !== null
            ? 'Current shipment position'
            : ($latestLocatedEvent?->placeLabel() ?? $shipment->destination?->name ?? 'Destination');

        if ($latitude === null || $longitude === null) {
            return response()->json([
                'success' => false,
                'message' => 'No coordinates are available for this shipment.',
            ]);
        }

        $data = $weather->current((float) $latitude, (float) $longitude);

        if ($data === null) {
            return response()->json([
                'success' => false,
                'message' => 'Weather service is unavailable right now. Tracking data is unaffected.',
            ]);
        }

        return response()->json([
            'success' => true,
            'weather' => $data,
            'location_label' => $label,
            'coordinates' => ['lat' => (float) $latitude, 'lng' => (float) $longitude],
        ]);
    }

    /**
     * @return array{customers: Collection, carriers: Collection, locations: Collection}
     */
    private function formOptions(User $user): array
    {
        return [
            'customers' => User::query()
                ->where('role', 'customer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'company']),
            'carriers' => Carrier::query()
                ->when(! $user->isAdmin(), fn ($query) => $query->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'is_active']),
            'locations' => Location::orderBy('country')->orderBy('name')->get(),
        ];
    }

    private function buildTimeline(Shipment $shipment): Collection
    {
        $items = $shipment->trackingEvents->map(fn ($event) => [
            'kind' => 'tracking',
            'at' => $event->event_time,
            'title' => $event->status->label(),
            'place' => $event->placeLabel(),
            'description' => $event->description,
            'badge' => $event->status->label(),
            'badge_classes' => $event->status->badgeClasses(),
            'dot_classes' => $event->status->dotClasses(),
            'actor' => $event->creator?->name,
        ]);

        foreach ($shipment->exceptions as $exception) {
            $items->push([
                'kind' => 'exception',
                'at' => $exception->detected_at,
                'title' => $exception->type->label().' reported',
                'place' => $exception->status->label(),
                'description' => $exception->description,
                'badge' => $exception->severity->label().' severity',
                'badge_classes' => 'bg-rose-50 text-rose-700 ring-rose-200',
                'dot_classes' => 'bg-rose-500',
                'actor' => $exception->reporter?->name,
            ]);

            if ($exception->resolved_at !== null) {
                $items->push([
                    'kind' => 'resolution',
                    'at' => $exception->resolved_at,
                    'title' => $exception->type->label().' resolved',
                    'place' => 'Resolution recorded',
                    'description' => $exception->resolution_notes,
                    'badge' => 'Resolved',
                    'badge_classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                    'dot_classes' => 'bg-emerald-500',
                    'actor' => $exception->resolver?->name,
                ]);
            }
        }

        return $items->sortBy(fn ($item) => $item['at']->getTimestamp())->values();
    }

    private function locationPayload(?Location $location): ?array
    {
        if ($location === null) {
            return null;
        }

        return [
            'name' => $location->name,
            'city' => $location->city,
            'country' => $location->country,
            'lat' => $location->latitude,
            'lng' => $location->longitude,
        ];
    }
}
