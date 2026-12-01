@extends('layouts.app')

@section('title', 'Shipments')
@section('subtitle', $filters ? 'Filtered shipment register' : 'Complete shipment register')

@inject('etaService', 'App\Services\EtaService')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">{{ auth()->user()->isCustomer() ? 'My shipments' : 'Shipments' }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ number_format($shipments->total()) }} shipment(s) in your scope · page {{ $shipments->currentPage() }} of {{ $shipments->lastPage() }}
                </p>
            </div>
            @if (auth()->user()->isStaff())
                <a href="{{ route('shipments.create') }}" class="btn btn-primary">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New shipment
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('shipments.index') }}" class="card p-4">
            <div class="grid gap-3 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <label for="q" class="label">Search</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Shipment number, customer, carrier, city…">
                </div>
                <div class="lg:col-span-2">
                    <label for="status" class="label">Status</label>
                    <select id="status" name="status" class="select">
                        <option value="">All statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="carrier_id" class="label">Carrier</label>
                    <select id="carrier_id" name="carrier_id" class="select">
                        <option value="">All carriers</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>{{ $carrier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="delay" class="label">Delivery</label>
                    <select id="delay" name="delay" class="select">
                        <option value="">All</option>
                        <option value="on_time" @selected(($filters['delay'] ?? '') === 'on_time')>On time</option>
                        <option value="delayed" @selected(($filters['delay'] ?? '') === 'delayed')>Delayed</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="per_page" class="label">Rows</label>
                    <select id="per_page" name="per_page" class="select">
                        @foreach ([10, 25, 50] as $size)
                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 10) === $size)>{{ $size }} per page</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="from" class="label">Departure from</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="input">
                </div>
                <div class="lg:col-span-2">
                    <label for="to" class="label">Departure to</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="input">
                </div>
                <div class="lg:col-span-3">
                    <label for="sort" class="label">Sort by</label>
                    <select id="sort" name="sort" class="select">
                        <option value="created_at" @selected(($filters['sort'] ?? 'created_at') === 'created_at')>Date created</option>
                        <option value="shipment_number" @selected(($filters['sort'] ?? '') === 'shipment_number')>Shipment number</option>
                        <option value="current_status" @selected(($filters['sort'] ?? '') === 'current_status')>Status</option>
                        <option value="expected_arrival" @selected(($filters['sort'] ?? '') === 'expected_arrival')>Expected arrival</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="direction" class="label">Direction</label>
                    <select id="direction" name="direction" class="select">
                        <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Descending</option>
                        <option value="asc" @selected(($filters['direction'] ?? '') === 'asc')>Ascending</option>
                    </select>
                </div>
                <div class="flex items-end gap-2 lg:col-span-3">
                    <button type="submit" class="btn btn-dark flex-1">Apply filters</button>
                    <a href="{{ route('shipments.index') }}" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Shipment</th>
                            <th>Route</th>
                            @if (auth()->user()->isStaff())
                                <th>Customer</th>
                            @endif
                            <th>Carrier</th>
                            <th>Status</th>
                            <th>ETA / delay</th>
                            <th>Departure</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($shipments as $shipment)
                            @php($delay = $etaService->analyze($shipment))
                            <tr>
                                <td>
                                    <a href="{{ route('shipments.show', $shipment) }}" class="link font-mono text-xs">{{ $shipment->shipment_number }}</a>
                                    <p class="mt-0.5 text-[11px] capitalize text-slate-400">{{ str_replace('_', ' ', $shipment->cargo_type) }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-semibold text-slate-700">{{ $shipment->origin?->code }} &rarr; {{ $shipment->destination?->code }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $shipment->origin?->city }}, {{ $shipment->origin?->country_code }} &middot; {{ $shipment->destination?->city }}, {{ $shipment->destination?->country_code }}</p>
                                </td>
                                @if (auth()->user()->isStaff())
                                    <td class="max-w-[170px] truncate text-xs text-slate-600">{{ $shipment->customer?->company ?? $shipment->customer?->name }}</td>
                                @endif
                                <td class="text-xs text-slate-600">{{ $shipment->carrier?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $shipment->current_status->badgeClasses() }}">{{ $shipment->current_status->label() }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $delay['tier']->badgeClasses() }}">{{ $delay['tier']->label() }}</span>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        {{ $delay['eta']?->format('d M Y H:i') ?? 'No ETA' }}
                                    </p>
                                </td>
                                <td class="text-xs text-slate-600">{{ $shipment->expected_departure?->format('d M Y') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-secondary btn-sm">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->isStaff() ? 8 : 7 }}">
                                    <div class="empty-state">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 7.5 12 2.25 3 7.5m18 0-9 5.25m9-5.25v9L12 21.75M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                                        </span>
                                        <p class="text-sm font-semibold text-slate-700">No shipments match these filters</p>
                                        <p class="text-xs text-slate-500">Try widening the search or resetting the filters.</p>
                                        <a href="{{ route('shipments.index') }}" class="btn btn-secondary btn-sm mt-2">Reset filters</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($shipments->hasPages())
                <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Showing {{ $shipments->firstItem() }}–{{ $shipments->lastItem() }} of {{ $shipments->total() }} shipments
                    </p>
                    {{ $shipments->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
