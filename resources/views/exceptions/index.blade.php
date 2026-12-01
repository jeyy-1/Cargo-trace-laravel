@extends('layouts.app')

@section('title', 'Exceptions')
@section('subtitle', 'Detected issues and their resolution status')

@section('content')
    @php
        $isStaff = auth()->user()->isStaff();
        $total = array_sum($stats);
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Exceptions</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ $total }} exception(s) recorded in your scope</p>
            </div>
            @if ($isStaff)
                <a href="{{ route('exceptions.create') }}" class="btn btn-primary">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Report exception
                </a>
            @endif
        </div>

        <div class="grid gap-4 grid-cols-3">
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open</p>
                <p class="mt-2 text-2xl font-bold text-rose-600">{{ $stats['open'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Investigating</p>
                <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['investigating'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Resolved</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $stats['resolved'] }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('exceptions.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end">
            <div class="flex-1 sm:min-w-[180px]">
                <label for="q" class="label">Shipment number</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="SHP-…">
            </div>
            <div class="sm:w-44">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-44">
                <label for="severity" class="label">Severity</label>
                <select id="severity" name="severity" class="select">
                    <option value="">All severities</option>
                    @foreach ($severities as $severity)
                        <option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-52">
                <label for="type" class="label">Type</label>
                <select id="type" name="type" class="select">
                    <option value="">All types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('exceptions.index') }}" class="btn btn-secondary">Reset</a>
        </form>

        <div class="space-y-4">
            @forelse ($exceptions as $exception)
                <div class="card">
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-mono text-xs font-semibold text-sky-700 hover:underline">
                                    {{ $exception->shipment?->shipment_number }}
                                </a>
                                <span class="text-sm font-semibold text-slate-900">{{ $exception->type->label() }}</span>
                                <span class="badge {{ $exception->severity->badgeClasses() }}">{{ $exception->severity->label() }}</span>
                                <span class="badge {{ $exception->status->badgeClasses() }}">{{ $exception->status->label() }}</span>
                            </div>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $exception->description }}</p>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $exception->shipment?->customer?->company ?? $exception->shipment?->customer?->name }}
                                &middot; {{ $exception->shipment?->carrier?->name }}
                                &middot; detected {{ $exception->detected_at?->format('d M Y H:i') }}
                                @if ($exception->reporter) by {{ $exception->reporter->name }} @endif
                                @if ($exception->resolved_at)
                                    &middot; resolved in {{ $exception->resolutionHours() }} h
                                @endif
                            </p>
                            @if ($exception->resolution_notes)
                                <p class="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800 ring-1 ring-inset ring-emerald-200">
                                    <span class="font-semibold">Resolution:</span> {{ $exception->resolution_notes }}
                                    @if ($exception->resolver) <span class="text-emerald-600">— {{ $exception->resolver->name }}</span> @endif
                                </p>
                            @endif
                        </div>
                        <a href="{{ route('shipments.show', $exception->shipment) }}" class="btn btn-secondary btn-sm shrink-0">Open shipment</a>
                    </div>

                    @if ($isStaff && ! $exception->isResolved())
                        <div class="border-t border-slate-100 px-5 py-3">
                            <details @if ($errors->any() && (int) old('_exception_id') === $exception->id) open @endif>
                                <summary class="cursor-pointer text-xs font-semibold text-sky-700 hover:text-sky-800">Update status</summary>
                                <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mt-3 grid gap-3 sm:grid-cols-12">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="_exception_id" value="{{ $exception->id }}">

                                    <div class="sm:col-span-3">
                                        <label class="label">Status</label>
                                        <select name="status" class="select">
                                            @foreach ($exception->status->allowedTransitions() as $statusOption)
                                                <option value="{{ $statusOption->value }}" @selected(old('_exception_id') == $exception->id && old('status') === $statusOption->value)>{{ $statusOption->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="sm:col-span-3">
                                        <label class="label">Severity</label>
                                        <select name="severity" class="select">
                                            @foreach ($severities as $severityOption)
                                                <option value="{{ $severityOption->value }}" @selected($exception->severity === $severityOption)>{{ $severityOption->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="sm:col-span-4">
                                        <label class="label">Resolution notes</label>
                                        <input type="text" name="resolution_notes" value="{{ old('_exception_id') == $exception->id ? old('resolution_notes') : '' }}"
                                            class="input" placeholder="Required when resolving">
                                    </div>

                                    <div class="flex items-end sm:col-span-2">
                                        <button type="submit" class="btn btn-dark btn-sm w-full">Save</button>
                                    </div>
                                </form>
                            </details>
                        </div>
                    @endif
                </div>
            @empty
                <div class="card">
                    <div class="empty-state">
                        <p class="text-sm font-semibold text-slate-700">No exceptions found</p>
                        <p class="text-xs text-slate-500">Adjust the filters, or report a new exception from a shipment.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if ($exceptions->hasPages())
            <div class="card flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">Showing {{ $exceptions->firstItem() }}–{{ $exceptions->lastItem() }} of {{ $exceptions->total() }}</p>
                {{ $exceptions->links() }}
            </div>
        @endif
    </div>
@endsection
