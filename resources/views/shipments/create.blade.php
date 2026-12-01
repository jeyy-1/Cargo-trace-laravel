@extends('layouts.app')

@section('title', 'New shipment')
@section('subtitle', 'Create a shipment record and start its lifecycle')

@section('content')
    <form method="POST" action="{{ route('shipments.store') }}" class="space-y-5">
        @csrf

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Create shipment</h1>
                <p class="mt-0.5 text-sm text-slate-500">A unique shipment number and the initial CREATED tracking event are generated automatically.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('shipments.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save shipment</button>
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <div class="space-y-5 xl:col-span-2">
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Parties &amp; routing</h2>
                        <span class="chip">Step 1</span>
                    </div>
                    <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                        <div>
                            <label for="customer_id" class="label label-required">Customer</label>
                            <select id="customer_id" name="customer_id" class="select @error('customer_id') input-error @enderror" required>
                                <option value="">Select a customer</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                                        {{ $customer->name }}{{ $customer->company ? ' · '.$customer->company : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="carrier_id" class="label label-required">Carrier</label>
                            <select id="carrier_id" name="carrier_id" class="select @error('carrier_id') input-error @enderror" required>
                                <option value="">Select a carrier</option>
                                @foreach ($carriers as $carrier)
                                    <option value="{{ $carrier->id }}" @selected((string) old('carrier_id') === (string) $carrier->id)>
                                        {{ $carrier->name }} ({{ $carrier->code }}){{ $carrier->is_active ? '' : ' — inactive' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('carrier_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="origin_location_id" class="label label-required">Origin location</label>
                            <select id="origin_location_id" name="origin_location_id" class="select @error('origin_location_id') input-error @enderror" required>
                                <option value="">Select origin</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected((string) old('origin_location_id') === (string) $location->id)>
                                        {{ $location->name }} — {{ $location->city }}, {{ $location->country }}
                                    </option>
                                @endforeach
                            </select>
                            @error('origin_location_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="destination_location_id" class="label label-required">Destination location</label>
                            <select id="destination_location_id" name="destination_location_id" class="select @error('destination_location_id') input-error @enderror" required>
                                <option value="">Select destination</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected((string) old('destination_location_id') === (string) $location->id)>
                                        {{ $location->name }} — {{ $location->city }}, {{ $location->country }}
                                    </option>
                                @endforeach
                            </select>
                            @error('destination_location_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Cargo details</h2>
                        <span class="chip">Step 2</span>
                    </div>
                    <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                        <div>
                            <label for="cargo_type" class="label label-required">Cargo type</label>
                            <select id="cargo_type" name="cargo_type" class="select @error('cargo_type') input-error @enderror" required>
                                <option value="">Select cargo type</option>
                                @foreach (config('cargotrace.cargo_types') as $value => $label)
                                    <option value="{{ $value }}" @selected(old('cargo_type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('cargo_type')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="weight_kg" class="label label-required">Total weight (kg)</label>
                                <input id="weight_kg" name="weight_kg" type="number" step="0.01" min="0.01"
                                    value="{{ old('weight_kg') }}" class="input @error('weight_kg') input-error @enderror" placeholder="0.00">
                                @error('weight_kg')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="volume_cbm" class="label">Volume (CBM)</label>
                                <input id="volume_cbm" name="volume_cbm" type="number" step="0.001" min="0"
                                    value="{{ old('volume_cbm') }}" class="input @error('volume_cbm') input-error @enderror" placeholder="Optional">
                                @error('volume_cbm')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="notes" class="label">Operational notes</label>
                            <textarea id="notes" name="notes" rows="3" class="textarea @error('notes') input-error @enderror"
                                placeholder="Special handling instructions, documentation, customer requests…">{{ old('notes') }}</textarea>
                            @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Cargo items</h2>
                            <p class="text-xs text-slate-500">At least one item is required. Item detail is visible to the customer.</p>
                        </div>
                        <button type="button" id="add-item" class="btn btn-secondary btn-sm">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            Add item
                        </button>
                    </div>
                    <div class="space-y-3 px-5 py-5">
                        @if ($errors->has('items'))
                            <p class="error-text">{{ $errors->first('items') }}</p>
                        @endif

                        <div id="item-rows" class="space-y-3">
                            @foreach (old('items', [[]]) as $rowIndex => $row)
                                @include('shipments._item-row', ['index' => $rowIndex, 'item' => $row])
                            @endforeach
                        </div>

                        <template id="item-row-template">
                            @include('shipments._item-row', ['index' => '__INDEX__', 'item' => []])
                        </template>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Schedule</h2>
                        <span class="chip">Step 3</span>
                    </div>
                    <div class="space-y-4 px-5 py-5">
                        <div>
                            <label for="expected_departure" class="label label-required">Expected departure</label>
                            <input id="expected_departure" name="expected_departure" type="datetime-local"
                                value="{{ old('expected_departure', now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i')) }}"
                                class="input @error('expected_departure') input-error @enderror" required>
                            @error('expected_departure')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="expected_arrival" class="label label-required">Expected arrival</label>
                            <input id="expected_arrival" name="expected_arrival" type="datetime-local"
                                value="{{ old('expected_arrival', now()->addDays(14)->setTime(18, 0)->format('Y-m-d\TH:i')) }}"
                                class="input @error('expected_arrival') input-error @enderror" required>
                            @error('expected_arrival')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="estimated_arrival" class="label">Estimated arrival (ETA)</label>
                            <input id="estimated_arrival" name="estimated_arrival" type="datetime-local"
                                value="{{ old('estimated_arrival') }}" class="input @error('estimated_arrival') input-error @enderror">
                            <p class="help-text">Optional. When present, the delay tier is calculated against this ETA.</p>
                            @error('estimated_arrival')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="card bg-slate-900 p-5 text-slate-200 ring-slate-800">
                    <h3 class="text-sm font-semibold text-white">How the lifecycle works</h3>
                    <ol class="mt-3 space-y-2 text-xs leading-relaxed text-slate-300">
                        <li class="flex gap-2"><span class="font-mono text-sky-400">01</span> Saving the shipment creates the CREATED status and first tracking event.</li>
                        <li class="flex gap-2"><span class="font-mono text-sky-400">02</span> Status moves only forward: BOOKED → PICKED UP → IN TRANSIT → DELIVERED.</li>
                        <li class="flex gap-2"><span class="font-mono text-sky-400">03</span> Tracking events are append-only; earlier history is never overwritten.</li>
                    </ol>
                </div>
            </div>
        </div>
    </form>
@endsection
