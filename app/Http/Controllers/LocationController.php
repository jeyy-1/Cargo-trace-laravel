<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\AuditService;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Location::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(Location::TYPES)],
            'country' => ['nullable', 'string', 'max:120'],
        ]);

        $locations = Location::query()
            ->withCount(['originShipments', 'destinationShipments'])
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.$term.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('city', 'like', $like));
            })
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['country'] ?? null, fn ($query, $country) => $query->where('country', $country))
            ->orderBy('country')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('locations.index', [
            'locations' => $locations,
            'filters' => $filters,
            'countries' => Location::query()->distinct()->orderBy('country')->pluck('country'),
            'stats' => [
                'total' => Location::count(),
                'ports' => Location::where('type', 'port')->count(),
                'airports' => Location::where('type', 'airport')->count(),
                'warehouses' => Location::where('type', 'warehouse')->count(),
            ],
        ]);
    }

    public function store(StoreLocationRequest $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['country_code'] = strtoupper($data['country_code']);

        $location = Location::create($data);

        $audit->log($request->user(), 'location.created', $location, "Created location {$location->name}.");

        return back()->with('success', "Location {$location->name} created.");
    }

    public function update(UpdateLocationRequest $request, Location $location, AuditService $audit): RedirectResponse
    {
        $old = $location->only(['name', 'code', 'type', 'city', 'country', 'latitude', 'longitude']);
        $data = $request->validated();
        $data['country_code'] = strtoupper($data['country_code']);

        $location->update($data);

        $audit->log($request->user(), 'location.updated', $location, "Updated location {$location->name}.", $old, $location->only(['name', 'code', 'type', 'city', 'country', 'latitude', 'longitude']));

        return back()->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        $this->authorize('delete', $location);

        $referenced = Shipment::withTrashed()
            ->where('origin_location_id', $location->id)
            ->orWhere('destination_location_id', $location->id)
            ->exists();

        if ($referenced) {
            return back()->with('error', 'This location is referenced by shipments and cannot be deleted.');
        }

        $name = $location->name;
        $audit->log($request->user(), 'location.deleted', $location, "Deleted location {$name}.");
        $location->delete();

        return back()->with('success', "Location {$name} deleted.");
    }

    /**
     * Admin helper: look up coordinates through OpenStreetMap Nominatim.
     * The external failure path is surfaced to the UI, not thrown.
     */
    public function geocode(Request $request, GeocodingService $geocoder): JsonResponse
    {
        $this->authorize('create', Location::class);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:190'],
        ]);

        $result = $geocoder->search($validated['q']);

        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => 'No coordinates found, or the geocoding service is unavailable. Enter coordinates manually.',
            ]);
        }

        return response()->json([
            'success' => true,
            'result' => $result,
        ]);
    }
}
