<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CarrierApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Carrier::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', Rule::in(['0', '1', 0, 1, 'true', 'false'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.$term.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->when(array_key_exists('active', $filters), fn ($query) => $query->where('is_active', $request->boolean('active')))
            ->orderBy('name')
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();

        return CarrierResource::collection($carriers);
    }

    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $carrier = Carrier::create($data);

        return (new CarrierResource($carrier->loadCount('shipments')))
            ->additional(['message' => 'Carrier created.'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Carrier $carrier): CarrierResource
    {
        $this->authorize('view', $carrier);

        return new CarrierResource($carrier->loadCount('shipments'));
    }
}
