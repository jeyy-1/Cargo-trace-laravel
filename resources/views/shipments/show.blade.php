@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('subtitle', 'Shipment workspace')

@section('content')
    @php
        $user = auth()->user();
        $isStaff = $user->isStaff();
        $steps = \App\Enums\ShipmentStatus::cases();
        $currentIndex = $shipment->current_status->stepIndex();
        $progress = $shipment->progressPercent();
    @endphp

    <div class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('shipments.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    Back to shipments
                </a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="font-mono text-2xl font-bold tracking-tight text-slate-900">{{ $shipment->shipment_number }}</h1>
                    <span class="badge {{ $shipment->current_status->badgeClasses() }}">{{ $shipment->current_status->label() }}</span>
                    <span class="badge {{ $delay['tier']->badgeClasses() }}">{{ $delay['tier']->label() }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $shipment->origin?->name }} ({{ $shipment->origin?->code }})
                    <span class="mx-1 text-slate-300">&rarr;</span>
                    {{ $shipment->destination?->name }} ({{ $shipment->destination?->code }})
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                @if ($isStaff)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="btn btn-secondary">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                        Edit
                    </a>
                @endif
                @if ($user->isAdmin())
                    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}"
                        data-confirm="Archive shipment {{ $shipment->shipment_number }}? Tracking history stays available for audit.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary text-rose-600 hover:bg-rose-50">Archive</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Lifecycle stepper --}}
        <div class="card px-5 py-5">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lifecycle progress</p>
                <p class="text-xs font-semibold text-slate-700">{{ $progress }}% complete</p>
            </div>
            <div class="mt-4 flex items-start overflow-x-auto pb-1">
                @foreach ($steps as $step)
                    <div class="flex flex-1 items-start">
                        <div class="flex min-w-[72px] flex-col items-center text-center">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full text-xs font-bold ring-4 ring-white
                                {{ $currentIndex >= $step->stepIndex() ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-400' }}">
                                @if ($currentIndex > $step->stepIndex())
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m4.5 12.75 6 6 9-13.5"/></svg>
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            <span class="mt-2 whitespace-nowrap text-[11px] font-semibold {{ $currentIndex >= $step->stepIndex() ? 'text-slate-900' : 'text-slate-400' }}">{{ $step->label() }}</span>
                        </div>
                        @if (! $loop->last)
                            <div class="mt-4 h-0.5 flex-1 rounded-full {{ $currentIndex > $step->stepIndex() ? 'bg-slate-900' : 'bg-slate-200' }}"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <div class="space-y-5 xl:col-span-2">
                {{-- Map --}}
                <div class="card overflow-hidden">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Shipment map</h2>
                            <p class="text-xs text-slate-500">Origin, waypoints, current position and destination</p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] text-slate-500">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-teal-600"></span>Origin</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Position</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-indigo-600"></span>Destination</span>
                        </div>
                    </div>
                    <div class="p-3">
                        <div id="shipment-map" class="ct-map"></div>
                        <p class="mt-2 px-1 text-[11px] text-slate-400">
                            Click any marker for event detail. Map data &copy; OpenStreetMap contributors, tiles by OpenStreetMap.
                        </p>
                    </div>
                </div>

                {{-- Timeline --}}
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Tracking &amp; travel history</h2>
                            <p class="text-xs text-slate-500">{{ $shipment->trackingEvents->count() }} tracking event(s) · append-only history</p>
                        </div>
                    </div>
                    <div class="px-5 py-5">
                        @forelse ($timeline->reverse() as $item)
                            <div class="timeline-item">
                                <span class="timeline-dot {{ $item['dot_classes'] }}"></span>
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-900">{{ $item['title'] }}</p>
                                        <p class="text-xs text-slate-500">{{ $item['place'] }}</p>
                                        @if (! empty($item['description']))
                                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $item['description'] }}</p>
                                        @endif
                                        @if (! empty($item['actor']))
                                            <p class="mt-1 text-[11px] text-slate-400">Recorded by {{ $item['actor'] }}</p>
                                        @endif
                                    </div>
                                    <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                                        <span class="badge {{ $item['badge_classes'] }}">{{ $item['badge'] }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $item['at']->format('d M Y H:i') }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state">
                                <p class="text-sm font-semibold text-slate-700">No tracking events yet</p>
                                <p class="text-xs text-slate-500">Record the first event to start the travel history.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Exceptions --}}
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Exceptions</h2>
                            <p class="text-xs text-slate-500">{{ $shipment->openExceptions->count() }} open · {{ $shipment->exceptions->count() }} total</p>
                        </div>
                        @if ($isStaff)
                            <div class="flex gap-2">
                                <a href="{{ route('exceptions.create', ['shipment' => $shipment->id]) }}" class="btn btn-secondary btn-sm">Full form</a>
                                <a href="{{ route('exceptions.index') }}" class="btn btn-ghost btn-sm">All exceptions</a>
                            </div>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse ($shipment->exceptions as $exception)
                            <div class="px-5 py-4">
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-slate-900">{{ $exception->type->label() }}</span>
                                            <span class="badge {{ $exception->severity->badgeClasses() }}">{{ $exception->severity->label() }} severity</span>
                                            <span class="badge {{ $exception->status->badgeClasses() }}">{{ $exception->status->label() }}</span>
                                        </div>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $exception->description }}</p>
                                        <p class="mt-1 text-[11px] text-slate-400">
                                            Detected {{ $exception->detected_at?->format('d M Y H:i') }}
                                            @if ($exception->reporter) · by {{ $exception->reporter->name }} @endif
                                            @if ($exception->resolved_at) · resolved {{ $exception->resolved_at->format('d M Y H:i') }} @endif
                                        </p>
                                        @if ($exception->resolution_notes)
                                            <p class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800 ring-1 ring-inset ring-emerald-200">
                                                <span class="font-semibold">Resolution:</span> {{ $exception->resolution_notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                @if ($isStaff)
                                    <details class="mt-3" @if ($errors->any() && (int) old('_exception_id') === $exception->id) open @endif>
                                        <summary class="cursor-pointer text-xs font-semibold text-sky-700 hover:text-sky-800">Update this exception</summary>
                                        <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mt-3 grid gap-3 rounded-xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200 sm:grid-cols-12">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="_exception_id" value="{{ $exception->id }}">

                                            <div class="sm:col-span-3">
                                                <label class="label">Status</label>
                                                <select name="status" class="select">
                                                    @foreach (collect([$exception->status, ...$exception->status->allowedTransitions()])->unique('value') as $statusOption)
                                                        <option value="{{ $statusOption->value }}" @selected(old('_exception_id') == $exception->id && old('status', $exception->status->value) === $statusOption->value)>{{ $statusOption->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="sm:col-span-3">
                                                <label class="label">Severity</label>
                                                <select name="severity" class="select">
                                                    @foreach ($exceptionSeverities as $severityOption)
                                                        <option value="{{ $severityOption->value }}" @selected($exception->severity === $severityOption)>{{ $severityOption->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="sm:col-span-6">
                                                <label class="label">Resolution notes</label>
                                                <input type="text" name="resolution_notes" value="{{ old('_exception_id') == $exception->id ? old('resolution_notes') : $exception->resolution_notes }}"
                                                    class="input" placeholder="Required when resolving">
                                            </div>

                                            <div class="flex justify-end sm:col-span-12">
                                                <button type="submit" class="btn btn-dark btn-sm">Save exception</button>
                                            </div>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        @empty
                            <div class="empty-state">
                                <p class="text-sm font-semibold text-slate-700">No exceptions recorded</p>
                                <p class="text-xs text-slate-500">This shipment is running without reported issues.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right column --}}
            <div class="space-y-5">
                {{-- Delay / ETA --}}
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">ETA &amp; delay</h2>
                        <span class="badge {{ $delay['tier']->badgeClasses() }}">{{ $delay['tier']->label() }}</span>
                    </div>
                    <div class="space-y-4 px-5 py-5">
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>Journey progress</span>
                                <span class="font-semibold text-slate-700">{{ $progress }}%</span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-500" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>

                        <dl class="space-y-2.5 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Expected departure</dt>
                                <dd class="font-semibold text-slate-800">{{ $shipment->expected_departure?->format('d M Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Expected arrival</dt>
                                <dd class="font-semibold text-slate-800">{{ $delay['expected_arrival']?->format('d M Y H:i') ?? '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Estimated arrival (ETA)</dt>
                                <dd class="font-semibold text-slate-800">{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? 'Not set' }}</dd>
                            </div>
                            @if ($shipment->actual_arrival)
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-slate-500">Actual arrival</dt>
                                    <dd class="font-semibold text-emerald-700">{{ $shipment->actual_arrival->format('d M Y H:i') }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="rounded-xl bg-slate-50 px-3 py-3 text-xs leading-relaxed text-slate-600 ring-1 ring-inset ring-slate-100">
                            {{ $delay['reason'] }}
                            <p class="mt-1.5 text-[11px] text-slate-400">
                                Thresholds: &gt;0–{{ (int) $delay['thresholds']['medium'] }}h low,
                                &gt;{{ (int) $delay['thresholds']['medium'] }}–{{ (int) $delay['thresholds']['high'] }}h medium,
                                &gt;{{ (int) $delay['thresholds']['high'] }}h high.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Summary --}}
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Shipment summary</h2>
                    </div>
                    <div class="px-5 py-5">
                        <dl class="space-y-2.5 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500">Customer</dt>
                                <dd class="text-right font-semibold text-slate-800">
                                    {{ $shipment->customer?->name }}
                                    @if ($shipment->customer?->company)
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $shipment->customer->company }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500">Carrier</dt>
                                <dd class="text-right font-semibold text-slate-800">
                                    {{ $shipment->carrier?->name ?? '—' }}
                                    @if ($shipment->carrier?->code)
                                        <span class="block text-[11px] font-normal text-slate-500">{{ $shipment->carrier->code }}</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Cargo type</dt>
                                <dd class="font-semibold capitalize text-slate-800">{{ str_replace('_', ' ', $shipment->cargo_type) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Total weight</dt>
                                <dd class="font-semibold text-slate-800">{{ number_format((float) $shipment->weight_kg, 2) }} kg</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Volume</dt>
                                <dd class="font-semibold text-slate-800">{{ $shipment->volume_cbm !== null ? number_format((float) $shipment->volume_cbm, 3).' CBM' : '—' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Created by</dt>
                                <dd class="font-semibold text-slate-800">{{ $shipment->creator?->name ?? 'System' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-slate-500">Created at</dt>
                                <dd class="font-semibold text-slate-800">{{ $shipment->created_at?->format('d M Y H:i') }}</dd>
                            </div>
                        </dl>

                        @if ($shipment->notes)
                            <div class="mt-4 rounded-xl bg-slate-50 px-3 py-3 text-xs leading-relaxed text-slate-600 ring-1 ring-inset ring-slate-100">
                                <p class="mb-1 font-semibold text-slate-700">Operational notes</p>
                                {{ $shipment->notes }}
                            </div>
                        @endif

                        @if ($shipment->items->isNotEmpty())
                            <div class="mt-4 border-t border-slate-100 pt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Items</p>
                                <ul class="mt-2 space-y-2">
                                    @foreach ($shipment->items as $item)
                                        <li class="flex items-start justify-between gap-3 text-xs">
                                            <span class="min-w-0 text-slate-700">{{ $item->description }}</span>
                                            <span class="shrink-0 font-semibold text-slate-800">&times; {{ $item->quantity }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Weather --}}
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Weather at position</h2>
                            <p class="text-xs text-slate-500">Live conditions via Open-Meteo</p>
                        </div>
                        <button type="button" id="weather-refresh" class="btn btn-ghost btn-sm">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16.023 9.348h4.992V4.5m-.9 10.152a8.25 8.25 0 1 1-3.006-9.604l3.375 2.25"/></svg>
                            Refresh
                        </button>
                    </div>
                    <div class="px-5 py-5">
                        <div id="weather-panel" class="text-xs text-slate-500">Loading current conditions…</div>
                    </div>
                </div>

                @if ($isStaff)
                    {{-- Add tracking --}}
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">Record tracking event</h2>
                                <p class="text-xs text-slate-500">Status moves only to the next allowed step</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('shipments.tracking', $shipment) }}" class="space-y-3 px-5 py-5">
                            @csrf

                            <div>
                                <label for="tracking-status" class="label label-required">Status</label>
                                <select id="tracking-status" name="status" class="select @error('status') input-error @enderror" required>
                                    @foreach ($allowedStatuses as $statusOption)
                                        <option value="{{ $statusOption->value }}" @selected(old('status') === $statusOption->value)>
                                            {{ $statusOption->label() }}{{ $statusOption === $shipment->current_status ? ' (current)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('status')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="tracking-time" class="label label-required">Event time</label>
                                <input id="tracking-time" type="datetime-local" step="1" name="event_time"
                                    value="{{ old('event_time', now()->format('Y-m-d\TH:i:s')) }}"
                                    max="{{ now()->format('Y-m-d\TH:i:s') }}"
                                    class="input @error('event_time') input-error @enderror" required>
                                @error('event_time')<p class="error-text">{{ $message }}</p>@enderror
                                <p class="help-text">Events cannot be backdated before the latest recorded event.</p>
                            </div>

                            <div>
                                <label for="tracking-location" class="label">Known location</label>
                                <select id="tracking-location" name="location_id" class="select">
                                    <option value="">— Use a custom location name —</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}"
                                            data-lat="{{ $location->latitude }}" data-lng="{{ $location->longitude }}"
                                            @selected((string) old('location_id') === (string) $location->id)>
                                            {{ $location->name }} — {{ $location->city }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="tracking-location-name" class="label">Custom location name</label>
                                <input id="tracking-location-name" type="text" name="location_name" value="{{ old('location_name') }}"
                                    class="input @error('location_name') input-error @enderror" placeholder="e.g. Suez Canal Anchorage">
                                @error('location_name')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="tracking-lat" class="label">Latitude</label>
                                    <input id="tracking-lat" type="number" step="0.0000001" name="latitude" value="{{ old('latitude') }}"
                                        class="input @error('latitude') input-error @enderror" placeholder="-90 to 90">
                                    @error('latitude')<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="tracking-lng" class="label">Longitude</label>
                                    <input id="tracking-lng" type="number" step="0.0000001" name="longitude" value="{{ old('longitude') }}"
                                        class="input @error('longitude') input-error @enderror" placeholder="-180 to 180">
                                    @error('longitude')<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div>
                                <label for="tracking-eta" class="label">Updated estimated arrival</label>
                                <input id="tracking-eta" type="datetime-local" name="estimated_arrival"
                                    value="{{ old('estimated_arrival') }}" class="input @error('estimated_arrival') input-error @enderror">
                            </div>

                            <div>
                                <label for="tracking-description" class="label">Description</label>
                                <textarea id="tracking-description" name="description" rows="2" class="textarea" placeholder="Details visible on the timeline">{{ old('description') }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-full">Record event</button>
                        </form>
                    </div>

                    {{-- Add exception --}}
                    <div class="card">
                        <div class="card-header">
                            <div>
                                <h2 class="text-sm font-semibold text-slate-900">Report exception</h2>
                                <p class="text-xs text-slate-500">Customer and staff are notified automatically</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3 px-5 py-5">
                            @csrf

                            <div>
                                <label for="exception-type" class="label label-required">Type</label>
                                <select id="exception-type" name="type" class="select @error('type') input-error @enderror" required>
                                    @foreach ($exceptionTypes as $typeOption)
                                        <option value="{{ $typeOption->value }}" @selected(old('type') === $typeOption->value)>{{ $typeOption->label() }}</option>
                                    @endforeach
                                </select>
                                @error('type')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="exception-severity" class="label label-required">Severity</label>
                                <select id="exception-severity" name="severity" class="select @error('severity') input-error @enderror" required>
                                    @foreach ($exceptionSeverities as $severityOption)
                                        <option value="{{ $severityOption->value }}" @selected(old('severity') === $severityOption->value)>{{ $severityOption->label() }}</option>
                                    @endforeach
                                </select>
                                @error('severity')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="exception-detected" class="label label-required">Detected at</label>
                                <input id="exception-detected" type="datetime-local" step="1" name="detected_at"
                                    value="{{ old('detected_at', now()->format('Y-m-d\TH:i:s')) }}"
                                    max="{{ now()->format('Y-m-d\TH:i:s') }}"
                                    class="input @error('detected_at') input-error @enderror" required>
                                @error('detected_at')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="exception-description" class="label label-required">Description</label>
                                <textarea id="exception-description" name="description" rows="2" class="textarea" placeholder="What happened, and what action was taken?">{{ old('type') ? old('description') : '' }}</textarea>
                            </div>

                            <button type="submit" class="btn btn-secondary w-full">Report exception</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script type="application/json" id="shipment-map-data">{!! json_encode($mapData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mapData = JSON.parse(document.getElementById('shipment-map-data').textContent);
            window.CargoTrace.map('shipment-map', mapData);

            const weatherUrl = @json(route('shipments.weather', $shipment));
            const refreshButton = document.getElementById('weather-refresh');

            window.CargoTrace.loadWeather(weatherUrl, 'weather-panel', refreshButton);

            refreshButton?.addEventListener('click', function () {
                window.CargoTrace.loadWeather(weatherUrl, 'weather-panel', refreshButton);
            });

            const locationSelect = document.getElementById('tracking-location');
            const latitudeInput = document.getElementById('tracking-lat');
            const longitudeInput = document.getElementById('tracking-lng');

            locationSelect?.addEventListener('change', function () {
                const option = locationSelect.selectedOptions[0];

                if (option?.dataset.lat) {
                    latitudeInput.value = option.dataset.lat;
                }

                if (option?.dataset.lng) {
                    longitudeInput.value = option.dataset.lng;
                }
            });
        });
    </script>
@endpush
