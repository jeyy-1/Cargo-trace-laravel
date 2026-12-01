<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ExceptionStatus::class)],
            'severity' => ['nullable', Rule::enum(ExceptionSeverity::class)],
            'type' => ['nullable', Rule::enum(ExceptionType::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $base = ShipmentException::query()
            ->whereHas('shipment', fn ($query) => $query->visibleTo($request->user()));

        $exceptions = (clone $base)
            ->with(['shipment.customer', 'shipment.carrier', 'reporter', 'resolver'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['severity'] ?? null, fn ($query, $severity) => $query->where('severity', $severity))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->whereHas(
                'shipment',
                fn ($shipmentQuery) => $shipmentQuery->where('shipment_number', 'like', '%'.$term.'%'),
            ))
            ->orderByDesc('detected_at')
            ->paginate(12)
            ->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'filters' => $filters,
            'types' => ExceptionType::cases(),
            'severities' => ExceptionSeverity::cases(),
            'statuses' => ExceptionStatus::cases(),
            'stats' => [
                'open' => (clone $base)->where('status', ExceptionStatus::OPEN->value)->count(),
                'investigating' => (clone $base)->where('status', ExceptionStatus::INVESTIGATING->value)->count(),
                'resolved' => (clone $base)->where('status', ExceptionStatus::RESOLVED->value)->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', ShipmentException::class);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest()
            ->limit(200)
            ->get();

        return view('exceptions.create', [
            'shipments' => $shipments,
            'types' => ExceptionType::cases(),
            'severities' => ExceptionSeverity::cases(),
        ]);
    }

    public function store(StoreExceptionRequest $request, ExceptionService $service): RedirectResponse
    {
        $shipment = $request->route('shipment');

        if (! $shipment instanceof Shipment) {
            $shipment = Shipment::findOrFail($request->integer('shipment_id'));
        }

        $exception = $service->open($shipment, $request->safe()->except('shipment_id'), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "{$exception->type->label()} exception recorded.");
    }

    public function update(
        UpdateExceptionRequest $request,
        ShipmentException $exception,
        ExceptionService $service,
    ): RedirectResponse {
        $service->update($exception, $request->validated(), $request->user());

        return back()->with('success', 'Exception updated successfully.');
    }
}
