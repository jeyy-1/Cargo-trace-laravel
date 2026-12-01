<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCarrierRequest;
use App\Http\Requests\UpdateCarrierRequest;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Carrier::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.$term.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like));
            })
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('carriers.index', [
            'carriers' => $carriers,
            'filters' => $filters,
            'stats' => [
                'total' => Carrier::count(),
                'active' => Carrier::where('is_active', true)->count(),
                'inactive' => Carrier::where('is_active', false)->count(),
            ],
        ]);
    }

    public function store(StoreCarrierRequest $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $carrier = Carrier::create($data);

        $audit->log($request->user(), 'carrier.created', $carrier, "Created carrier {$carrier->name}.");

        return back()->with('success', "Carrier {$carrier->name} created.");
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        $old = $carrier->only(['name', 'code', 'is_active']);
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $carrier->update($data);

        $audit->log($request->user(), 'carrier.updated', $carrier, "Updated carrier {$carrier->name}.", $old, $carrier->only(['name', 'code', 'is_active']));

        return back()->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        $this->authorize('delete', $carrier);

        if (Shipment::withTrashed()->where('carrier_id', $carrier->id)->exists()) {
            return back()->with('error', 'This carrier is referenced by shipments and cannot be deleted. Deactivate it instead.');
        }

        $name = $carrier->name;
        $audit->log($request->user(), 'carrier.deleted', $carrier, "Deleted carrier {$name}.");
        $carrier->delete();

        return back()->with('success', "Carrier {$name} deleted.");
    }
}
