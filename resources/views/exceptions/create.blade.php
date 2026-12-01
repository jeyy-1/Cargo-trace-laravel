@extends('layouts.app')

@section('title', 'Report exception')
@section('subtitle', 'Log an operational issue against a shipment')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Report exception</h1>
                <p class="mt-0.5 text-sm text-slate-500">The customer and all active staff are notified immediately.</p>
            </div>
            <a href="{{ route('exceptions.index') }}" class="btn btn-secondary">Back to exceptions</a>
        </div>

        <form method="POST" action="{{ route('exceptions.store') }}" class="card">
            @csrf

            <div class="space-y-4 px-5 py-5">
                <div>
                    <label for="shipment_id" class="label label-required">Shipment</label>
                    <select id="shipment_id" name="shipment_id" class="select @error('shipment_id') input-error @enderror" required>
                        <option value="">Select a shipment</option>
                        @foreach ($shipments as $option)
                            <option value="{{ $option->id }}" @selected((string) old('shipment_id', request('shipment')) === (string) $option->id)>
                                {{ $option->shipment_number }} — {{ $option->origin?->city }} &rarr; {{ $option->destination?->city }}
                                ({{ $option->customer?->company ?? $option->customer?->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('shipment_id')<p class="error-text">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="type" class="label label-required">Exception type</label>
                        <select id="type" name="type" class="select @error('type') input-error @enderror" required>
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="error-text">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="severity" class="label label-required">Severity</label>
                        <select id="severity" name="severity" class="select @error('severity') input-error @enderror" required>
                            @foreach ($severities as $severity)
                                <option value="{{ $severity->value }}" @selected(old('severity') === $severity->value)>{{ $severity->label() }}</option>
                            @endforeach
                        </select>
                        @error('severity')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="detected_at" class="label label-required">Detected at</label>
                    <input id="detected_at" type="datetime-local" step="1" name="detected_at"
                        value="{{ old('detected_at', now()->format('Y-m-d\TH:i:s')) }}"
                        max="{{ now()->format('Y-m-d\TH:i:s') }}"
                        class="input @error('detected_at') input-error @enderror" required>
                    @error('detected_at')<p class="error-text">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="label label-required">Description</label>
                    <textarea id="description" name="description" rows="4" class="textarea @error('description') input-error @enderror"
                        placeholder="Describe the issue, its impact on the shipment and any immediate action taken." required>{{ old('description') }}</textarea>
                    @error('description')<p class="error-text">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                <a href="{{ route('exceptions.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Report exception</button>
            </div>
        </form>

        <div class="card bg-amber-50 p-5 ring-amber-100">
            <h3 class="text-sm font-semibold text-amber-900">Severity guidance</h3>
            <ul class="mt-2 space-y-1 text-xs leading-relaxed text-amber-900/80">
                <li><strong>Low</strong> — minor delay or documentation note with no operational impact.</li>
                <li><strong>Medium</strong> — delay under 24 hours or a non-critical handling issue.</li>
                <li><strong>High</strong> — significant delay, customs hold or cargo at risk.</li>
                <li><strong>Critical</strong> — damaged cargo, safety risk or loss of custody.</li>
            </ul>
        </div>
    </div>
@endsection
