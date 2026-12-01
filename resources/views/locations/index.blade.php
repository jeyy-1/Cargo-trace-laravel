@extends('layouts.app')

@section('title', 'Locations')
@section('subtitle', 'Ports, airports and warehouses on the network')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $typeBadge = fn (string $type) => match ($type) {
            'port' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'airport' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            'warehouse' => 'bg-amber-50 text-amber-800 ring-amber-200',
            default => 'bg-slate-100 text-slate-600 ring-slate-200',
        };
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Locations</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ $stats['total'] }} locations across the Asia &ndash; Europe corridor</p>
            </div>
            @if ($isAdmin)
                <button type="button" class="btn btn-primary" data-modal-open="location-add-modal">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Add location
                </button>
            @endif
        </div>

        <div class="grid gap-4 grid-cols-2 xl:grid-cols-4">
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">All locations</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['total'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ports</p>
                <p class="mt-2 text-2xl font-bold text-sky-600">{{ $stats['ports'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Airports</p>
                <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $stats['airports'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Warehouses</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['warehouses'] }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('locations.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="label">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Name, code or city">
            </div>
            <div class="sm:w-44">
                <label for="type" class="label">Type</label>
                <select id="type" name="type" class="select">
                    <option value="">All types</option>
                    @foreach (\App\Models\Location::TYPES as $type)
                        <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-56">
                <label for="country" class="label">Country</label>
                <select id="country" name="country" class="select">
                    <option value="">All countries</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country }}" @selected(($filters['country'] ?? '') === $country)>{{ $country }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('locations.index') }}" class="btn btn-secondary">Reset</a>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Location</th>
                            <th>City / country</th>
                            <th>Coordinates</th>
                            <th>Shipments</th>
                            @if ($isAdmin)
                                <th class="text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($locations as $location)
                            @php($usage = $location->origin_shipments_count + $location->destination_shipments_count)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-800">{{ $location->name }}</span>
                                        <span class="badge {{ $typeBadge($location->type) }}">{{ ucfirst($location->type) }}</span>
                                    </div>
                                    <p class="font-mono text-[11px] text-slate-400">{{ $location->code }}</p>
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ $location->city }}, {{ $location->country }}
                                    <p class="text-[11px] text-slate-400">{{ $location->country_code }}{{ $location->timezone ? ' · '.$location->timezone : '' }}</p>
                                </td>
                                <td class="text-xs">
                                    @if ($location->hasCoordinates())
                                        <span class="font-mono text-[11px] text-slate-600">{{ number_format($location->latitude, 4) }}, {{ number_format($location->longitude, 4) }}</span>
                                    @else
                                        <span class="badge bg-amber-50 text-amber-700 ring-amber-200">No coordinates</span>
                                    @endif
                                </td>
                                <td><span class="chip">{{ $usage }} movement(s)</span></td>
                                @if ($isAdmin)
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="location-edit-{{ $location->id }}">Edit</button>
                                            <form method="POST" action="{{ route('locations.destroy', $location) }}"
                                                data-confirm="Delete location {{ $location->name }}? Locations used by shipments cannot be deleted.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 5 : 4 }}">
                                    <div class="empty-state">
                                        <p class="text-sm font-semibold text-slate-700">No locations found</p>
                                        <p class="text-xs text-slate-500">Adjust the filters or add a new location.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($locations->hasPages())
                <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Showing {{ $locations->firstItem() }}–{{ $locations->lastItem() }} of {{ $locations->total() }}</p>
                    {{ $locations->links() }}
                </div>
            @endif
        </div>
    </div>

    @if ($isAdmin)
        {{-- Add location modal --}}
        <div id="location-add-modal" class="modal-overlay hidden">
            <div class="modal-panel">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Add location</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Ports, airports, warehouses or cities.</p>
                    </div>
                    <button type="button" class="btn-icon" data-modal-close aria-label="Close">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('locations.store') }}" class="mt-5 space-y-4">
                    @csrf
                    @include('locations._form', ['location' => null])

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                        <button type="submit" class="btn btn-primary">Create location</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit modals --}}
        @foreach ($locations as $location)
            <div id="location-edit-{{ $location->id }}" class="modal-overlay hidden">
                <div class="modal-panel">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Edit location</h2>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $location->name }} · {{ $location->code }}</p>
                        </div>
                        <button type="button" class="btn-icon" data-modal-close aria-label="Close">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('locations.update', $location) }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_edit_id" value="{{ $location->id }}">
                        @include('locations._form', ['location' => $location])

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        @if ($errors->any() && old('_edit_id'))
            <script>window.__reopenModal = 'location-edit-{{ (int) old('_edit_id') }}';</script>
        @elseif ($errors->any())
            <script>window.__reopenModal = 'location-add-modal';</script>
        @endif
    @endif
@endsection
